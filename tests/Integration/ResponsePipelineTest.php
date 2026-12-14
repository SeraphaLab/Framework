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
use Serapha\Routing\UrlGenerator;
use Serapha\Tests\Support\FakeHttpOutput;

final class ResponsePipelineTest extends TestCase
{
    public function testRedirectingMiddlewareSkipsDownstreamHandler(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/?/user/create';
        $middleware = new RedirectingMiddleware();
        $downstreamCalled = false;
        $handler = new Handler(static function (Request $request) use (&$downstreamCalled): Response {
            $downstreamCalled = true;

            return new Response();
        });

        $response = $middleware->process(new Request(), $handler);

        self::assertFalse($downstreamCalled);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame(UrlGenerator::to('/login'), $response->getHeaderLine('Location'));
    }

    public function testMiddlewareRedirectRespectsRoutingModeAndStatus(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/Serapha/public/index.php';
        $handler = new Handler(static fn(Request $request): Response => new Response());

        $_SERVER['REQUEST_URI'] = '/Serapha/public/?/user/create';
        $response = (new RedirectingMiddleware())->process(new Request(), $handler);
        self::assertSame('/Serapha/public/?/login', $response->getHeaderLine('Location'));

        $_SERVER['REQUEST_URI'] = '/Serapha/public/user/create';
        $response = (new RedirectingMiddleware('/x', 303))->process(new Request(), $handler);
        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/Serapha/public/x', $response->getHeaderLine('Location'));
    }

    public function testPassThroughMiddlewareReturnsControllerResponseUnchanged(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/pass-through';
        Route::get('/pass-through', [
            'uses' => static fn(): Response => (new Response(201))->withHeader('X-Source', 'controller'),
            'middleware' => [PassThroughMiddleware::class],
        ]);
        $output = new FakeHttpOutput();

        Route::dispatch(new Container(), new ResponseEmitter($output));

        self::assertSame(201, $output->statusCode);
        self::assertContains(['X-Source: controller', false], $output->headers);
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
    public function __construct(private string $path = '/login', private int $status = 302)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        return $this->redirect($this->path, $this->status);
    }
}

final class PassThroughMiddleware extends Middleware
{
    public function process(Request $request, Handler $handler): Response
    {
        return $handler->handle($request);
    }
}
