<?php
declare(strict_types=1);

namespace Serapha\Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Serapha\Routing\UrlGenerator;

final class UrlGeneratorTest extends TestCase
{
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    #[DataProvider('urlProvider')]
    public function testTo(string $scriptName, string $requestUri, string $path, string $expected): void
    {
        $_SERVER['SCRIPT_NAME'] = $scriptName;
        $_SERVER['REQUEST_URI'] = $requestUri;

        self::assertSame($expected, UrlGenerator::to($path));
    }

    public static function urlProvider(): iterable
    {
        $sub = '/Serapha/public/index.php';

        yield 'query-string mode in subdirectory' => [$sub, '/Serapha/public/?/user/create', '/login', '/Serapha/public/?/login'];
        yield 'rewrite mode in subdirectory' => [$sub, '/Serapha/public/user/create', '/login', '/Serapha/public/login'];
        yield 'query-string mode at document root' => ['/index.php', '/?/user/create', '/login', '/?/login'];
        yield 'rewrite mode at document root' => ['/index.php', '/user/create', '/login', '/login'];
        yield 'path without leading slash' => ['/index.php', '/?/user', 'login', '/?/login'];
        yield 'absolute url' => ['/index.php', '/?/user', 'https://example.com/x', 'https://example.com/x'];
        yield 'protocol-relative url' => ['/index.php', '/?/user', '//example.com/x', '//example.com/x'];
        yield 'query joined with ampersand' => ['/index.php', '/?/user', '/a?b=1', '/?/a&b=1'];
        yield 'query kept in rewrite mode' => ['/index.php', '/user', '/a?b=1', '/a?b=1'];
        yield 'fragment preserved' => ['/index.php', '/?/user', '/a?b=1#top', '/?/a&b=1#top'];
    }
}
