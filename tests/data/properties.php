<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Properties;

use ArrayObject;
use Closure;
use Countable;
use DateTime;
use DateTimeImmutable;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Currency;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Failure;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Items;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\QuantityError;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Shape;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Success;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Value;
use UnitEnum;

final readonly class Unmarked
{
    public function __construct(public int $size) {}
}

interface UnmarkedInterface {}

/**
 * @template T of DateTimeImmutable
 */
final readonly class Reported implements Value
{
    public ?string $declared;

    /**
     * @param list<string|null> $list
     * @param array{note: ?string} $shape
     * @param Items<?string> $items
     * @param list<DateTimeImmutable> $moments
     * @param Items<DateTime> $changing
     * @param T $bounded
     * @param array{at: DateTime, again: DateTime, other: Unmarked} $several
     * @param ArrayObject<int, ?DateTime> $outer
     * @param iterable<Unmarked> $iterable
     */
    private function __construct(
        private int $hidden,
        protected int $shielded,
        public ?int $nullable,
        public int|null $union,
        public array $list,
        public array $shape,
        public Items $items,
        public DateTimeImmutable $at,
        public array $moments,
        public Items $changing,
        public DateTimeImmutable $bounded,
        public Closure $function,
        public Unmarked $unmarked,
        public UnmarkedInterface $interface,
        public Shape|DateTime $shapeOrTime,
        public array $several,
        public ArrayObject $outer,
        public iterable $iterable,
        public object $object,
        public ?DateTime $both,
        private Unmarked $hiddenAndUnmarked,
    ) {}
}

/**
 * @template-covariant T
 * @template-covariant V of Value
 * @template-covariant N of Value|null
 */
final readonly class Allowed implements Value
{
    public const ?string NOTE = null;

    /**
     * @param list<string> $list
     * @param array<string, list<Shape>> $nested
     * @param T $any
     * @param V $bounded
     * @param N $boundedByNull
     * @param list<N> $listOfBoundedByNull
     * @param Items<T> $items
     * @param Items<Items<Currency>> $deep
     * @param Success<Shape>|Failure<QuantityError> $result
     * @param class-string<DateTime|null> $class
     */
    private function __construct(
        public int|string $scalar,
        public float $rate,
        public bool $flag,
        public array $list,
        public array $nested,
        public array $untyped,
        public mixed $any,
        public Value $bounded,
        public ?Value $boundedByNull,
        public array $listOfBoundedByNull,
        public Items $items,
        public Items $deep,
        public Success|Failure $result,
        public string $class,
        public Currency $enum,
        public UnitEnum $anyEnum,
        public Shape $shape,
        public Value&Countable $countable,
        public self $same,
        public \Missing\Type $missing,
    ) {}
}

final class StaticStateOfAValue implements Value
{
    private static ?DateTime $last = null;
}

abstract readonly class Shared implements Value
{
    protected function __construct(protected int $size) {}
}

trait Dated
{
    public readonly DateTimeImmutable $on;
}

final class UsesATrait implements Value
{
    use Dated;
}

final class NotAValue
{
    private ?DateTime $at = null;
}

enum Unit implements Value
{
    case Each;
}

final readonly class HoldsAFunction implements Value
{
    /**
     * @param Closure(?int): ?Unmarked $function
     */
    private function __construct(public Closure $function) {}
}
