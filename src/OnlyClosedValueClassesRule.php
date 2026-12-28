<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoMalformedValueClasses;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;

/**
 * Reports a value class that code can extend or change, or can build without going through a
 * factory method. It reports the first of these alone: a class that isn't final and readonly has
 * to be written again before its constructor matters, and one with an open constructor needs no
 * factory method until it is closed.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OnlyClosedValueClassesRule implements Rule
{
    public function __construct(private ValueMarker $marker)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();

        if (! $this->marker->marksClass($class)) {
            return [];
        }

        $problem = self::problemWith($class);

        if ($problem === null) {
            return [];
        }

        [$identifier, $message, $tip] = $problem;
        $declaration = $node->getOriginalNode();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('noMalformedValueClasses.' . $identifier)
                ->line(($declaration->name ?? $declaration)->getStartLine())
                ->tip($tip)
                ->build(),
        ];
    }

    /**
     * The identifier, message and tip of what is wrong with the class, or null when nothing is
     *
     * @return array{string, string, string}|null
     */
    private static function problemWith(ClassReflection $class): ?array
    {
        $name = $class->getDisplayName();

        if ($class->isAnonymous()) {
            return [
                'notFinalReadonly',
                'An anonymous class is marked as a value, but it can have no factory method that others call.',
                'Declare a `final readonly class` with a name, a private constructor and a public static factory method.',
            ];
        }

        if ($class->isAbstract()) {
            return [
                'notFinalReadonly',
                sprintf('The value class `%s` is abstract, so other classes can add to it and change what it holds.', $name),
                'Make it an interface that extends the marker, sealed with `@phpstan-sealed`, and each class that extends it a `final readonly class` that implements it.',
            ];
        }

        if (! $class->isFinalByKeyword() || ! $class->isReadOnly()) {
            return [
                'notFinalReadonly',
                sprintf('The value class `%s` isn\'t `final readonly`, so a subclass or a later write can change what it holds.', $name),
                'Declare it `final readonly class`.',
            ];
        }

        if (! $class->hasConstructor() || ! $class->getConstructor()->isPrivate()) {
            return [
                'constructor',
                sprintf('The value class `%s` has no private constructor, so any code can build one that no factory method checked.', $name),
                'Declare a private constructor that promotes each property, and a public static factory method that calls it.',
            ];
        }

        if (! self::hasFactoryMethod($class)) {
            return [
                'factoryMethod',
                sprintf('The value class `%s` has no public static method that returns one, so no code outside it can build one.', $name),
                'Add a factory method named for its input, such as `parse()`, which returns `self`, or a failure where an argument can be wrong.',
            ];
        }

        return null;
    }

    private static function hasFactoryMethod(ClassReflection $class): bool
    {
        foreach ($class->getNativeReflection()->getMethods() as $method) {
            if (! $method->isPublic() || ! $method->isStatic()) {
                continue;
            }

            foreach ($class->getNativeMethod($method->getName())->getVariants() as $variant) {
                if (self::gives($class, $variant->getReturnType())) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the type is the class, a union with it, or a generic class of it, such as
     * `Success<self>`. A list of the class, or a function that returns one, isn't one built.
     */
    private static function gives(ClassReflection $class, Type $returned): bool
    {
        $gives = false;

        TypeTraverser::map($returned, static function (Type $type, callable $traverse) use ($class, &$gives): Type {
            $gives = $gives || in_array($class->getName(), $type->getObjectClassNames(), strict: true);

            return $type->isArray()->yes() || $type->isString()->yes() || $type->isCallable()->yes() ? $type : $traverse($type);
        });

        return $gives;
    }
}
