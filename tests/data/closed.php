<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Closed;

use Closure;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\ErrorValue;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Failure;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\QuantityError;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Success;
use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Value;

readonly class NotFinal implements Value // reported: final readonly
{
    public function __construct(public int $size) {}
}

final class NotReadonly implements Value // reported: final readonly
{
    private function __construct(public readonly int $size) {}

    public static function of(int $size): self
    {
        return new self($size);
    }
}

/**
 * @final
 */
readonly class FinalByATagAlone implements ErrorValue // reported: final readonly
{
    private function __construct(public int $size) {}

    public static function of(int $size): self
    {
        return new self($size);
    }
}

abstract readonly class Shared implements Value // reported: abstract
{
    protected function __construct(public int $size) {}
}

final readonly class NoConstructor implements Value // reported: constructor
{
    public static function make(): self
    {
        return new self();
    }
}

final readonly class PublicConstructor implements ErrorValue // reported: constructor
{
    public function __construct(public int $size) {}
}

final readonly class ProtectedConstructor implements Value // reported: constructor
{
    protected function __construct(public int $size) {}

    public static function of(int $size): self
    {
        return new self($size);
    }
}

final readonly class NoFactoryMethod implements Value // reported: factory method
{
    private function __construct(public int $size) {}
}

final readonly class NoneThatIsPublicStaticAndGivesOne implements Value // reported: factory method
{
    private function __construct(public int $size) {}

    private static function hidden(int $size): self
    {
        return new self($size);
    }

    public function larger(): self
    {
        return self::hidden($this->size + 1);
    }

    public static function default(): int
    {
        return 1;
    }

    /**
     * @return Success<int>
     */
    public static function parse(): Success
    {
        return Success::of(1);
    }

    /**
     * @return list<self>
     */
    public static function several(): array
    {
        return [self::hidden(1)];
    }

    /**
     * @return class-string<self>
     */
    public static function name(): string
    {
        return self::class;
    }

    /**
     * @return Closure(int): self
     */
    public static function maker(): Closure
    {
        return self::hidden(...);
    }
}

$anonymous = new class implements Value // reported: anonymous
{
    public int $size;
};

final readonly class ReturnsItsName implements Value
{
    private function __construct(public int $size) {}

    public static function of(int $size): ReturnsItsName
    {
        return new self($size);
    }
}

final readonly class ReturnsStatic implements Value
{
    private function __construct(public int $size) {}

    public static function of(int $size): static
    {
        return new static($size);
    }
}

final readonly class ReturnsAUnion implements Value
{
    private function __construct(public int $size) {}

    public static function of(int $size): self|QuantityError
    {
        return $size < 0 ? QuantityError::Negative : new self($size);
    }
}

final readonly class ReturnsAGenericResult implements Value
{
    private function __construct(public int $size) {}

    public static function default(): int
    {
        return 1;
    }

    /**
     * @return \IanFlanagan\PhpResultType\Success<self>|\IanFlanagan\PhpResultType\Failure<QuantityError>
     */
    public static function parse(int $size): \IanFlanagan\PhpResultType\Success|\IanFlanagan\PhpResultType\Failure
    {
        // PHPStan reads the declaration alone
    }
}

trait MadeFromAnInteger
{
    public static function of(int $size): self
    {
        return new self($size);
    }
}

final readonly class FactoryMethodFromATrait implements Value
{
    use MadeFromAnInteger;

    private function __construct(public int $size) {}
}

interface Marked extends Value {}

enum Size implements Value
{
    case Small;
}

class NotAValue
{
    private ?NotAValue $other = null;

    public function copy(): self
    {
        return $this->other === null ? new self() : new self();
    }
}

#[\Attribute]
readonly class WithAnAttribute implements Value // reported: final readonly
{
}

final readonly class GivesOnlyACollectionOfItself implements Value // reported: factory method
{
    private function __construct(public int $size) {}

    /**
     * @return \IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Items<self>
     */
    public static function all(): \IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Items {}
}
