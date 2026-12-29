<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data;

/**
 * Marks a type as a value, as php-result-type's Value does
 */
interface Value {}

interface ErrorValue extends Value {}

/**
 * @template-covariant T of Value|\UnitEnum|array<array-key, mixed>|string|int|null
 */
final readonly class Success implements Value
{
    /**
     * @param T $value
     */
    private function __construct(public Value|\UnitEnum|array|string|int|null $value) {}

    /**
     * @template V of Value|\UnitEnum|array<array-key, mixed>|string|int|null
     * @param V $value
     * @return self<V>
     */
    public static function of(Value|\UnitEnum|array|string|int|null $value): self
    {
        return new self($value);
    }
}

/**
 * @template-covariant E of ErrorValue
 */
final readonly class Failure implements Value
{
    /**
     * @param E $error
     */
    private function __construct(public ErrorValue $error) {}

    /**
     * @template F of ErrorValue
     * @param F $error
     * @return self<F>
     */
    public static function of(ErrorValue $error): self
    {
        return new self($error);
    }
}

/**
 * @template-covariant T
 */
final readonly class Items implements Value
{
    /**
     * @param list<T> $items
     */
    private function __construct(public array $items) {}

    /**
     * @template U
     * @param list<U> $items
     * @return self<U>
     */
    public static function fromArray(array $items): self
    {
        return new self($items);
    }
}

enum Currency
{
    case Eur;
}

enum QuantityError implements ErrorValue
{
    case Negative;
}

/**
 * @phpstan-sealed Circle|Square
 */
interface Shape extends Value {}

final readonly class Circle implements Shape
{
    private function __construct(public int $size) {}

    public static function of(int $size): self
    {
        return new self($size);
    }
}

final readonly class Square implements Shape
{
    private function __construct(public int $size) {}

    public static function of(int $size): self
    {
        return new self($size);
    }
}
