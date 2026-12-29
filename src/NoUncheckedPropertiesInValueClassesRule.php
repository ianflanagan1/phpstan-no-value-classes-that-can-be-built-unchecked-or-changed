<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Generic\TemplateType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;
use UnitEnum;

/**
 * Reports a property of a value class that is hidden, that can be null, or that holds an object
 * that is no value: one that can change, or whose data equality can't read.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class NoUncheckedPropertiesInValueClassesRule implements Rule
{
    public function __construct(private ValueMarker $marker)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();

        if ($node->isStatic() || ! $this->marker->marksClass($class)) {
            return [];
        }

        $name = $node->getName();
        $type = $class->getNativeProperty($name)->getReadableType();
        $errors = [];

        if (! $node->isPublic()) {
            $errors[] = self::error(
                $node,
                'hiddenProperty',
                sprintf('The value class `%s` hides its property `$%s`, which is part of what it is: equality compares public properties alone.', $class->getDisplayName(), $name),
                'Make it public. The class is readonly, so reading it can\'t change it.',
            );
        }

        if (self::canHoldNull($type)) {
            $errors[] = self::error(
                $node,
                'nullableProperty',
                sprintf('`$%s` can hold null, which doesn\'t say why nothing is there.', $name),
                'Give it a sealed interface with a class for each case, absence among them, such as `Delivered` and `NotDelivered`, or an enum where the cases hold nothing.',
            );
        }

        foreach ($this->objectsThatAreNoValue($type) as $held) {
            $errors[] = self::error(
                $node,
                'heldType',
                sprintf('`$%s` holds `%s`, which isn\'t marked as a value: it may change, and equality can\'t compare what it holds.', $name, $held),
                'Hold a value class or an enum. For a class of PHP\'s or a package\'s, hold its data, such as a timestamp for a `DateTimeImmutable`. Where the type is a value of this project\'s, mark it.',
            );
        }

        return $errors;
    }

    private static function error(ClassPropertyNode $property, string $identifier, string $message, string $tip): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('noValueClassesThatCanBeBuiltUncheckedOrChanged.' . $identifier)
            ->line($property->getStartLine())
            ->tip($tip)
            ->build();
    }

    /**
     * Whether null is among what the type, an array of it or a type argument of it names. A
     * template type isn't looked into: where the class is used, its type argument is.
     */
    private static function canHoldNull(Type $type): bool
    {
        $canHoldNull = false;

        TypeTraverser::map($type, static function (Type $part, callable $traverse) use (&$canHoldNull): Type {
            $canHoldNull = $canHoldNull || $part->isNull()->yes();

            return $part instanceof TemplateType || self::isNamedNotHeld($part) ? $part : $traverse($part);
        });

        return $canHoldNull;
    }

    /**
     * Each object type that the type is, an array of it holds or a type argument of it names, and
     * that is neither a value nor an enum. What such an object holds isn't looked into.
     *
     * @return array<string>
     */
    private function objectsThatAreNoValue(Type $type): array
    {
        $found = [];

        TypeTraverser::map($type, function (Type $part, callable $traverse) use (&$found): Type {
            if ($part instanceof UnionType || ! $part->isObject()->yes()) {
                return self::isNamedNotHeld($part) ? $part : $traverse($part);
            }

            if (! $this->isValue($part)) {
                $found[] = $part->describe(VerbosityLevel::typeOnly());

                return $part;
            }

            // The types a value has besides, as in `Value&Countable`, are of the same object
            return $part instanceof IntersectionType ? $part : $traverse($part);
        });

        return array_unique($found);
    }

    /**
     * Whether the object is a value or an enum's case. Of several types it has at once, one is
     * enough. A class that doesn't exist counts as one, since PHPStan reports it already.
     */
    private function isValue(Type $object): bool
    {
        $classes = $object->getObjectClassReflections();

        foreach ($classes as $class) {
            if ($this->marker->marks($class) || $class->is(UnitEnum::class)) {
                return true;
            }
        }

        return $classes === [] && $object->getObjectClassNames() !== [];
    }

    /**
     * Whether the types within this one are only named by it: a `class-string<T>` holds text, and
     * a function's parameters and result are no part of it.
     */
    private static function isNamedNotHeld(Type $type): bool
    {
        return $type->isString()->yes() || $type->isCallable()->yes();
    }
}
