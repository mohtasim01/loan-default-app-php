<?php
declare(strict_types=1);

namespace Tests;

use App\App;
use App\Config;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Validator;
use PHPUnit\Framework\TestCase;

/** Exercises the whole HTTP layer in-process (in-memory SQLite + fake ML client). */
final class ApiTest extends TestCase
{
    private App $app;
    private FakeMlClient $ml;
    /** @var array<string,mixed> */
    private array $payload;

    protected function setUp(): void
    {
        $root = dirname(__DIR__);
        $config = new Config(':memory:', 'http://unused', 'http://localhost:4200', 24, 1.0, $root . '/config/feature_schema.json');
        $this->ml = new FakeMlClient();
        $this->app = new App($config, Database::connect(':memory:'), $this->ml, Validator::fromFile($config->schemaPath));
        $this->payload = json_decode((string) file_get_contents(__DIR__ . '/payload.json'), true);
    }

    /** @param array<string,mixed>|null $body */
    private function call(string $method, string $path, ?array $body = null, ?string $token = null): Response
    {
        $headers = $token === null ? [] : ['authorization' => 'Bearer ' . $token];
        return $this->app->handle(new Request($method, $path, $headers, [], $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR)));
    }

    private function register(string $email = 'a@b.co'): string
    {
        $r = $this->call('POST', '/auth/register', ['email' => $email, 'name' => 'Ann', 'password' => 'secret123']);
        $this->assertSame(201, $r->status);
        return $r->body['token'];
    }

    public function testHealthReportsMlStatus(): void
    {
        $this->assertSame('ok', $this->call('GET', '/health')->body['ml_service']);
        $this->ml->down = true;
        $r = $this->call('GET', '/health');
        $this->assertSame(200, $r->status);
        $this->assertSame('down', $r->body['ml_service']);
    }

    public function testCorsHeadersAndPreflight(): void
    {
        $r = $this->call('OPTIONS', '/predict');
        $this->assertSame(204, $r->status);
        $this->assertSame('http://localhost:4200', $r->headers['Access-Control-Allow-Origin']);
        $this->assertStringContainsString('Authorization', $r->headers['Access-Control-Allow-Headers']);
    }

    public function testRegisterLoginAndMe(): void
    {
        $token = $this->register();
        $login = $this->call('POST', '/auth/login', ['email' => 'A@B.co', 'password' => 'secret123']);
        $this->assertSame(200, $login->status);
        $me = $this->call('GET', '/auth/me', null, $login->body['token']);
        $this->assertSame('a@b.co', $me->body['email']);
        $this->assertNotSame('', $token);
    }

    public function testRegisterValidationAndDuplicate(): void
    {
        $this->assertSame(400, $this->call('POST', '/auth/register', ['email' => 'bad', 'name' => '', 'password' => '1'])->status);
        $this->register();
        $this->assertSame(409, $this->call('POST', '/auth/register', ['email' => 'a@b.co', 'name' => 'x', 'password' => 'secret123'])->status);
    }

    public function testWrongPasswordIs401(): void
    {
        $this->register();
        $this->assertSame(401, $this->call('POST', '/auth/login', ['email' => 'a@b.co', 'password' => 'wrongpass1'])->status);
    }

    public function testPredictRequiresAuth(): void
    {
        $this->assertSame(401, $this->call('POST', '/predict', $this->payload)->status);
        $this->assertSame(401, $this->call('GET', '/predictions')->status);
    }

    public function testPredictStoresRecordAndListsIt(): void
    {
        $token = $this->register();
        $p = $this->call('POST', '/predict', $this->payload, $token);
        $this->assertSame(201, $p->status);
        $this->assertSame('High', $p->body['risk_band']);
        $list = $this->call('GET', '/predictions', null, $token);
        $this->assertCount(1, $list->body['items']);
        $detail = $this->call('GET', '/predictions/' . $p->body['id'], null, $token);
        $this->assertSame(200, $detail->status);
        $this->assertSame(366500.0, (float) $detail->body['input']['loan_amount']);
    }

    public function testUsersCannotSeeEachOthersRecords(): void
    {
        $a = $this->register('a@b.co');
        $b = $this->register('c@d.co');
        $id = $this->call('POST', '/predict', $this->payload, $a)->body['id'];
        $this->assertSame(404, $this->call('GET', '/predictions/' . $id, null, $b)->status);
        $this->assertSame([], $this->call('GET', '/predictions', null, $b)->body['items']);
    }

    public function testInvalidPredictBodyIs400(): void
    {
        $token = $this->register();
        $bad = $this->payload;
        $bad['Region'] = 'Mars';
        $this->assertSame(400, $this->call('POST', '/predict', $bad, $token)->status);
        $this->assertSame(400, $this->call('POST', '/predict', null, $token)->status);
    }

    public function testMlOutageGives502(): void
    {
        $token = $this->register();
        $this->ml->down = true;
        $this->assertSame(502, $this->call('POST', '/predict', $this->payload, $token)->status);
    }

    public function testLogoutRevokesToken(): void
    {
        $token = $this->register();
        $this->call('POST', '/auth/logout', null, $token);
        $this->assertSame(401, $this->call('GET', '/auth/me', null, $token)->status);
    }

    public function testUnknownRouteAndMethod(): void
    {
        $this->assertSame(404, $this->call('GET', '/nope')->status);
        $this->assertSame(405, $this->call('DELETE', '/health')->status);
    }
}
