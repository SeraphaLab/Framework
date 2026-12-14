<?php
declare(strict_types=1);

namespace Serapha\Controller;

use Serapha\Core\Container;
use Serapha\Core\Dispatcher;
use Serapha\Exception\RoutingException;
use Serapha\Routing\RouteParameterResolver;
use ReflectionMethod;

final class ControllerDispatcher
{
    protected Dispatcher $dispatcher;

    public function __construct(Container $container)
    {
        $this->dispatcher = new Dispatcher($container);
    }

    public function dispatch(string $controller, string $method, array $parameters): mixed
    {
        $instance = $this->dispatcher->resolve($controller);

        if (!method_exists($instance, $method) || !(new ReflectionMethod($instance, $method))->isPublic()) {
            throw new RoutingException('Action '.$controller.'::'.$method.' not found.');
        }

        $arguments = RouteParameterResolver::resolve(new ReflectionMethod($instance, $method), $parameters);

        return $instance->$method(...$arguments);
    }
}
