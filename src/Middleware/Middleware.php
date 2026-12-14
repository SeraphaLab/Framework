<?php
declare(strict_types=1);

namespace Serapha\Middleware;

use Serapha\Routing\Response;
use Serapha\Routing\Request;
use Serapha\Routing\Handler;
use Serapha\Routing\UrlGenerator;

abstract class Middleware
{
    /**
     * Process the request and delegate to the next handler.
     *
     * @param Request $request
     * @param Handler $handler
     * @return Response
     */
    abstract public function process(Request $request, Handler $handler): Response;

    /**
     * Create a new response with the given status code and body.
     *
     * @param int $statusCode
     * @param string $body
     * @return Response
     */
    protected function createResponse(int $statusCode = 200, string $body = ''): Response
    {
        $responseFactory = new Response();
        $response = $responseFactory->createResponse($statusCode);
        $response->getBody()->write($body);

        return $response;
    }

    /**
     * Create a redirect response to the given application path or absolute URL.
     *
     * @param string $path
     * @param int $status
     * @return Response
     */
    protected function redirect(string $path, int $status = 302): Response
    {
        return (new Response())->withRedirect(UrlGenerator::to($path), $status);
    }

    /**
     * Get a specific header value from the request.
     *
     * @param Request $request
     * @param string $header
     * @return string|null
     */
    protected function getHeader(Request $request, string $header): ?string
    {
        return $request->getHeaderLine($header) ?: null;
    }

    /**
     * Get a query parameter value from the request.
     *
     * @param Request $request
     * @param string $param
     * @return string|null
     */
    protected function getQueryParam(Request $request, string $param): ?string
    {
        $queryParams = $request->getQueryParams();
        return $queryParams[$param] ?? null;
    }
}
