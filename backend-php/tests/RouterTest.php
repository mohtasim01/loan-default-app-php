<?php
declare(strict_types=1);

namespace Tests;

use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesPathParamsAndMethods(): void
    {
        $router = new Router();
        $router->add('GET', '/predictions/{id}', fn () => 'detail');
        $match = $router->match('GET', '/predictions/42');
        $this->assertIsArray($match);
        $this->assertSame(['id' => '42'], $match[1]);
        $this->assertSame('405', $router->match('POST', '/predictions/42'));
        $this->assertNull($router->match('GET', '/nope'));
    }
}
