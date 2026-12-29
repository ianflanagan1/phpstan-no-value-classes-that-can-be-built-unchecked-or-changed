<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\ConstructionSites;

use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Value;

final readonly class Money implements Value
{
    private function __construct(public int $pence) {}

    public static function parse(int $pence): self
    {
        return new self(max(0, $pence));
    }

    public static function fromRow(int $pence): static
    {
        return new static($pence); // reported
    }

    public function plus(self $other): self
    {
        return new Money($this->pence + $other->pence); // reported
    }

    /**
     * @param list<int> $amounts
     * @return list<self>
     */
    public static function several(array $amounts): array
    {
        return array_map(
            static fn (int $pence): self => new SELF($pence), // reported
            $amounts,
        );
    }
}

final readonly class Members implements Value
{
    /**
     * @param list<int> $members
     */
    private function __construct(public array $members) {}

    /**
     * @param list<int> $members
     */
    public static function fromList(array $members): self
    {
        return self::holding(array_unique($members));
    }

    public function union(self $other): self
    {
        return self::holding([...$this->members, ...$other->members]);
    }

    /**
     * @param array<int> $members
     */
    private static function holding(array $members): self
    {
        return new self(array_values($members));
    }
}

final readonly class BuildsOtherObjects implements Value
{
    private function __construct(public Money $price) {}

    public static function of(int $pence, string $class): self
    {
        $other = new \ArrayObject([$pence]);
        $another = new $class();
        $helper = new class
        {
            public function again(): self
            {
                return new self();
            }

            public function more(): static
            {
                return new static();
            }
        };

        $last = new class
        {
            public function again(): self
            {
                return new self();
            }
        };

        return new self(Money::parse($pence));
    }
}

final readonly class BuiltInAnAnonymousClassToo implements Value
{
    private function __construct(public int $size) {}

    public static function of(int $size): self
    {
        $helper = new class
        {
            public function make(): object
            {
                return new BuiltInAnAnonymousClassToo(1);
            }
        };

        return new self($size); // reported
    }
}

final class NotAValue
{
    public static function one(): self
    {
        return new self();
    }

    public static function two(): self
    {
        return new self();
    }
}
