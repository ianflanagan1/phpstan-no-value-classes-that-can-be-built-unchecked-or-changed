<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged;

use PHPStan\Reflection\ClassReflection;

/**
 * Tells which types the project marks as values, by the interface the settings name.
 */
final readonly class ValueMarker
{
    public function __construct(private string $interface)
    {
    }

    /**
     * Whether the type is a value: a class, an enum or an interface that implements or extends the
     * marker, directly or through another, or the marker itself
     */
    public function marks(ClassReflection $type): bool
    {
        return $type->getName() === $this->interface || array_key_exists($this->interface, $type->getInterfaces());
    }

    /**
     * Whether these rules hold the type to the form of a value class. An enum has its form from
     * PHP, and an interface has none.
     */
    public function marksClass(ClassReflection $type): bool
    {
        return $type->isClass() && $this->marks($type);
    }
}
