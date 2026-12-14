<?php
declare(strict_types=1);

namespace Serapha\Routing;

use Serapha\Exception\RouteParameterException;
use ReflectionFunctionAbstract;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

final class RouteParameterResolver
{
    private const SCALAR_ORDER = ['int', 'float', 'bool'];

    /**
     * Convert raw route parameters to the types declared by the target.
     *
     * @param ReflectionFunctionAbstract $target
     * @param array<int|string, string> $parameters
     * @return array<int, mixed>
     * @throws RouteParameterException
     */
    public static function resolve(ReflectionFunctionAbstract $target, array $parameters): array
    {
        $values = array_values($parameters);
        $resolved = [];

        foreach ($target->getParameters() as $position => $parameter) {
            if ($parameter->isVariadic()) {
                foreach (array_slice($values, $position) as $value) {
                    $resolved[] = self::convert($target, $parameter, $value);
                }
                break;
            }

            if (!array_key_exists($position, $values)) {
                if ($parameter->isOptional()) {
                    break;
                }

                throw new RouteParameterException(sprintf(
                    'Missing route parameter $%s for %s.',
                    $parameter->getName(),
                    self::describe($target)
                ));
            }

            $resolved[] = self::convert($target, $parameter, $values[$position]);
        }

        return $resolved;
    }

    private static function convert(ReflectionFunctionAbstract $target, ReflectionParameter $parameter, mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $type = $parameter->getType();
        if ($type === null || $type instanceof ReflectionIntersectionType) {
            return $value;
        }

        $names = $type instanceof ReflectionUnionType
            ? array_map(static fn(ReflectionNamedType $named): string => $named->getName(), $type->getTypes())
            : [$type->getName()];

        if (in_array('string', $names, true) || in_array('mixed', $names, true)) {
            return $value;
        }

        $scalars = array_values(array_intersect(self::SCALAR_ORDER, $names));
        if ($scalars === []) {
            return $value;
        }

        foreach ($scalars as $scalar) {
            $converted = self::cast($scalar, $value);
            if ($converted !== null) {
                return $converted;
            }
        }

        throw new RouteParameterException(sprintf(
            'Route parameter $%s of %s must be of type %s, "%s" given.',
            $parameter->getName(),
            self::describe($target),
            implode('|', $scalars),
            $value
        ));
    }

    private static function cast(string $type, string $value): int|float|bool|null
    {
        return match ($type) {
            'int' => (($int = filter_var($value, FILTER_VALIDATE_INT)) === false) ? null : $int,
            'float' => (($float = filter_var($value, FILTER_VALIDATE_FLOAT)) === false) ? null : $float,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
        };
    }

    private static function describe(ReflectionFunctionAbstract $target): string
    {
        if ($target instanceof ReflectionMethod) {
            return $target->getDeclaringClass()->getName().'::'.$target->getName();
        }

        return 'Closure';
    }
}
