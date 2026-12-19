<?php
declare(strict_types=1);

namespace App;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Ml\MlClient;
use App\Ml\MlUnavailable;
use App\Repository\PredictionRepository;
use App\Repository\UserRepository;
use App\Service\TokenService;
use PDO;

/** Application kernel: routing, CORS, auth, and the REST endpoints. Pure (Request in, Response out). */
final class App
{
    private Router $router;
    private UserRepository $users;
    private TokenService $tokens;
    private PredictionRepository $predictions;

    public function __construct(
        private readonly Config $config,
        private readonly PDO $pdo,
        private readonly MlClient $ml,
        private readonly Validator $validator,
    ) {
        $this->users = new UserRepository($pdo);
        $this->tokens = new TokenService($pdo, $config->tokenTtlHours);
        $this->predictions = new PredictionRepository($pdo);
        $this->router = new Router();
        $this->routes();
    }

    private function routes(): void
    {
        $r = $this->router;
        $r->add('GET', '/health', fn (Request $q) => $this->health());
        $r->add('GET', '/schema', fn (Request $q) => Response::json($this->validator->schema()));
        $r->add('GET', '/model-info', fn (Request $q) => $this->viaMl(fn () => $this->ml->modelInfo()));
        $r->add('POST', '/auth/register', fn (Request $q) => $this->register($q));
        $r->add('POST', '/auth/login', fn (Request $q) => $this->login($q));
        $r->add('GET', '/auth/me', fn (Request $q) => $this->authed($q, fn (array $u) => Response::json($u)));
        $r->add('POST', '/auth/logout', fn (Request $q) => $this->logout($q));
        $r->add('POST', '/predict', fn (Request $q) => $this->authed($q, fn (array $u) => $this->predict($q, $u)));
        $r->add('GET', '/predictions', fn (Request $q) => $this->authed($q, fn (array $u) => Response::json(
            ['items' => $this->predictions->listFor($u['id'])]
        )));
        $r->add('GET', '/predictions/{id}', fn (Request $q, array $p) => $this->authed($q, fn (array $u) => $this->detail($u, (int) $p['id'])));
    }

    public function handle(Request $request): Response
    {
        $cors = [
            'Access-Control-Allow-Origin' => $this->config->corsOrigin,
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Max-Age' => '600',
            'Vary' => 'Origin',
        ];
        if ($request->method === 'OPTIONS') {
            return (new Response(204))->withHeaders($cors);
        }
        try {
            $match = $this->router->match($request->method, $request->path);
            if ($match === null) {
                $response = Response::error('Not found', 404);
            } elseif ($match === '405') {
                $response = Response::error('Method not allowed', 405);
            } else {
                [$handler, $params] = $match;
                $response = $handler($request, $params);
            }
        } catch (\Throwable $e) {
            error_log('Unhandled error: ' . $e->getMessage());
            $response = Response::error('Internal server error', 500);
        }
        return $response->withHeaders($cors);
    }

    private function health(): Response
    {
        try {
            $ml = $this->ml->health();
            $mlStatus = ($ml['status'] ?? '') === 'ok' ? 'ok' : 'degraded';
        } catch (MlUnavailable) {
            $mlStatus = 'down';
        }
        $this->pdo->query('SELECT 1');
        return Response::json([
            'status' => $mlStatus === 'ok' ? 'ok' : 'degraded',
            'service' => 'php-backend',
            'php' => PHP_VERSION,
            'database' => 'ok',
            'ml_service' => $mlStatus,
            'features' => count($this->validator->schema()),
        ]);
    }

    /** @param callable():array<mixed> $call */
    private function viaMl(callable $call): Response
    {
        try {
            return Response::json($call());
        } catch (MlUnavailable $e) {
            return Response::error('Research model service unavailable', 502);
        }
    }

    private function register(Request $q): Response
    {
        $body = $q->json();
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $name = trim((string) ($body['name'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $problems = [];
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $problems[] = 'email: invalid';
        }
        if ($name === '' || mb_strlen($name) > 80) {
            $problems[] = 'name: required (max 80 characters)';
        }
        if (strlen($password) < 8) {
            $problems[] = 'password: at least 8 characters';
        }
        if ($problems !== []) {
            return Response::error('Invalid input', 400, $problems);
        }
        $user = $this->users->create($email, $name, $password);
        if ($user === null) {
            return Response::error('E-mail already registered', 409);
        }
        return Response::json(['token' => $this->tokens->issue($user['id']), 'user' => $user], 201);
    }

    private function login(Request $q): Response
    {
        $body = $q->json();
        $user = $this->users->verify(
            strtolower(trim((string) ($body['email'] ?? ''))),
            (string) ($body['password'] ?? '')
        );
        if ($user === null) {
            return Response::error('Invalid e-mail or password', 401);
        }
        return Response::json(['token' => $this->tokens->issue($user['id']), 'user' => $user]);
    }

    private function logout(Request $q): Response
    {
        $token = $q->bearerToken();
        if ($token !== null) {
            $this->tokens->revoke($token);
        }
        return Response::json(['status' => 'logged out']);
    }

    /** @param callable(array{id:int,email:string,name:string}):Response $next */
    private function authed(Request $q, callable $next): Response
    {
        $token = $q->bearerToken();
        $userId = $token === null ? null : $this->tokens->userIdFor($token);
        $user = $userId === null ? null : $this->users->find($userId);
        if ($user === null) {
            return Response::error('Authentication required', 401)
                ->withHeaders(['WWW-Authenticate' => 'Bearer']);
        }
        return $next($user);
    }

    /** @param array{id:int,email:string,name:string} $user */
    private function predict(Request $q, array $user): Response
    {
        $body = $q->json();
        if ($body === null) {
            return Response::error('Expected a JSON object', 400);
        }
        [$clean, $problems] = $this->validator->validate($body);
        if ($problems !== []) {
            return Response::error('Invalid input', 400, $problems);
        }
        try {
            $result = $this->ml->predict($clean);
        } catch (MlUnavailable) {
            return Response::error('Research model service unavailable', 502);
        }
        $id = $this->predictions->save($user['id'], $clean, $result);
        return Response::json(['id' => $id] + $result, 201);
    }

    /** @param array{id:int,email:string,name:string} $user */
    private function detail(array $user, int $id): Response
    {
        $record = $this->predictions->findFor($user['id'], $id);
        return $record === null ? Response::error('Record not found', 404) : Response::json($record);
    }
}
