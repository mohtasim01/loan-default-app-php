<?php
declare(strict_types=1);

namespace App\Http;

/** Tiny method+path router. Patterns may contain {name} segments (digits/letters/dash). */
final class Router
{
    /** @var list<array{string,string,callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[\w-]+)', $pattern) . '$#';
        $this->routes[] = [strtoupper($method), (string) $regex, $handler];
    }

    /** @return array{callable, array<string,string>}|string|null handler+params, "405", or null (404) */
    public function match(string $method, string $path): array|string|null
    {
        $pathMatched = false;
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (preg_match($regex, $path, $found) === 1) {
                $pathMatched = true;
                if ($m === strtoupper($method)) {
                    $params = array_filter($found, 'is_string', ARRAY_FILTER_USE_KEY);
                    return [$handler, $params];
                }
            }
        }
        return $pathMatched ? '405' : null;
    }
}
