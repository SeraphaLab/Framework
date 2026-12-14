<?php
declare(strict_types=1);

namespace Serapha\Tests\Integration;

use PHPUnit\Framework\TestCase;
use carry0987\I18n\I18n;
use Serapha\Core\Container;
use Serapha\Exception\RoutingException;
use Serapha\Middleware\Middleware;
use Serapha\Routing\Handler;
use Serapha\Routing\Request;
use Serapha\Routing\Response;
use Serapha\Routing\ResponseEmitter;
use Serapha\Routing\Route;
use Serapha\Tests\Support\FakeHttpOutput;

final class ResponsePipelineTest extends TestCase
{
    public function testRedirectingMiddlewareSkipsDownstreamHandler(): void
    {
        $middleware = new RedirectingMiddleware();
        $downstreamCalled = false;
        $handler = new Handler(static function (Request $request, Response $response) use (&$downstreamCalled): Response {
            $downstreamCalled = true;

            return $response;
        });

        $response = $middleware->process(new Request(), new Response(), $handler);

        self::assertFalse($downstreamCalled);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));
    }

    public function testEmitterReceivesControllerStyleRedirectResponse(): void
    {
        $output = new FakeHttpOutput();
        $response = (new Response())->withRedirect('/dashboard', 303);
        $emitter = new ResponseEmitter($output);

        $emitter->emit($response);

        self::assertSame(303, $output->statusCode);
        self::assertSame([['Location: /dashboard', false]], $output->headers);
    }

    public function testRouteDispatchEmitsControllerRedirectResponse(): void
    {
        $output = new FakeHttpOutput();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/response-pipeline-controller';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        Route::get('/response-pipeline-controller', static fn(): Response => (new Response())->withRedirect('/dashboard'));
        $emitter = new ResponseEmitter($output);

        Route::dispatch(new Container(), $emitter);

        self::assertSame(302, $output->statusCode);
        self::assertSame([['Location: /dashboard', false]], $output->headers);
    }

    public function testRouteNormalizesStringAndArrayResults(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        Route::get('/normalize-string/{name}', static fn(string $name): string => 'Hello '.$name);
        Route::get('/normalize-array', static fn(): array => ['ok' => true]);

        $_SERVER['REQUEST_URI'] = '/normalize-string/World';
        $output = new FakeHttpOutput();
        Route::dispatch(new Container(), new ResponseEmitter($output));
        self::assertSame(200, $output->statusCode);
        self::assertContains(['Content-Type: text/html; charset=UTF-8', false], $output->headers);
        self::assertSame('Hello World', $output->body);

        $_SERVER['REQUEST_URI'] = '/normalize-array';
        $output = new FakeHttpOutput();
        Route::dispatch(new Container(), new ResponseEmitter($output));
        self::assertSame(200, $output->statusCode);
        self::assertContains(['Content-Type: application/json', false], $output->headers);
        self::assertSame('{"ok":true}', $output->body);
    }

    public function testRouteBindsTypedParametersIncludingZero(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        Route::get('/typed-user/{id}', static fn(int $id): array => ['id' => $id]);

        $_SERVER['REQUEST_URI'] = '/typed-user/0';
        $output = new FakeHttpOutput();
        Route::dispatch(new Container(), new ResponseEmitter($output));

        self::assertSame(200, $output->statusCode);
        self::assertSame('{"id":0}', $output->body);
    }

    public function testRouteReturnsNotFoundForUnconvertibleParameter(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/typed-item/abc';
        Route::get('/typed-item/{id}', static fn(int $id): array => ['id' => $id]);
        $container = new Container();
        $container->bind(I18n::class, static fn(): I18n => new class extends I18n {
            public function __construct()
            {
            }

            public function fetch(string $key, ?array $param = null): ?string
            {
                return 'not found';
            }
        });
        $output = new FakeHttpOutput();

        Route::dispatch($container, new ResponseEmitter($output));

        self::assertSame(404, $output->statusCode);
        self::assertSame('not found', $output->body);
    }

    public function testRouteRejectsUnsupportedResult(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/normalize-null';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        Route::get('/normalize-null', static function (): void {
        });

        $this->expectException(RoutingException::class);
        $this->expectExceptionMessage('must return a Response, string or array.');

        Route::dispatch(new Container(), new ResponseEmitter(new FakeHttpOutput()));
    }

    public function testRouteDispatchEmitsBadRequestResponseWithoutTerminating(): void
    {
        $output = new FakeHttpOutput();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/invalid?one?two';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $emitter = new ResponseEmitter($output);

        Route::dispatch(new Container(), $emitter);

        self::assertSame(400, $output->statusCode);
        self::assertSame([['X-Powered-By: Serapha', false]], $output->headers);
        self::assertSame('URL contains multiple question marks', $output->body);
    }
}

final class RedirectingMiddleware extends Middleware
{
    public function process(Request $request, Response $response, Handler $handler): Response
    {
        return $response->withRedirect('/login');
    }
}
