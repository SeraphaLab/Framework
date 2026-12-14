<?php
declare(strict_types=1);

namespace Serapha\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use Serapha\Exception\RouteParameterException;
use Serapha\Routing\RouteParameterResolver;

final class RouteParameterResolverTest extends TestCase
{
    private function resolve(callable $target, array $parameters): array
    {
        return RouteParameterResolver::resolve(new ReflectionFunction($target(...)), $parameters);
    }

    public function testConvertsScalarTypes(): void
    {
        $result = $this->resolve(static fn(int $id, float $price, bool $flag) => null, ['5', '1.5', 'true']);

        self::assertSame([5, 1.5, true], $result);
    }

    public function testZeroIsAValidInt(): void
    {
        self::assertSame([0], $this->resolve(static fn(int $id) => null, ['0']));
    }

    public function testNonNumericIntRaises(): void
    {
        $this->expectException(RouteParameterException::class);

        $this->resolve(static fn(int $id) => null, ['abc']);
    }

    public function testInvalidBoolRaises(): void
    {
        $this->expectException(RouteParameterException::class);

        $this->resolve(static fn(bool $flag) => null, ['maybe']);
    }

    public function testStringUnionAndUntypedPassThrough(): void
    {
        $result = $this->resolve(static fn(string|int $a, $b, ?string $c) => null, ['5', '6', '7']);

        self::assertSame(['5', '6', '7'], $result);
    }

    public function testScalarUnionTriesIntThenFloatThenBool(): void
    {
        $result = $this->resolve(static fn(int|float $a, int|float $b, float|bool $c) => null, ['5', '1.5', 'true']);

        self::assertSame([5, 1.5, true], $result);
    }

    public function testNullableBehavesLikeNonNullType(): void
    {
        self::assertSame([7], $this->resolve(static fn(?int $id) => null, ['7']));
    }

    public function testMissingOptionalParameterFallsBackToDefault(): void
    {
        self::assertSame([5], $this->resolve(static fn(int $id, ?string $name = null) => null, ['5']));
    }

    public function testMissingRequiredParameterRaises(): void
    {
        $this->expectException(RouteParameterException::class);

        $this->resolve(static fn(int $id) => null, []);
    }
}
