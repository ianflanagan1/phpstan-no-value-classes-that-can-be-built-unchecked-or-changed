<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests;

use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\OnlyClosedValueClassesRule;
use Override;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OnlyClosedValueClassesRule>
 */
final class OnlyClosedValueClassesRuleTest extends RuleTestCase
{
    private const string DATA = 'IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Closed\\';

    public function test_a_value_class_that_is_open_to_change_or_to_being_built_unchecked_is_reported_once(): void
    {
        $this->analyse([__DIR__ . '/data/types.php', __DIR__ . '/data/closed.php'], [
            self::notFinalReadonly(14, 'NotFinal'),
            self::notFinalReadonly(19, 'NotReadonly'),
            self::notFinalReadonly(32, 'FinalByATagAlone'),
            [
                'The value class `' . self::DATA . 'Shared` is abstract, so other classes can add to it and change what it holds.',
                42,
                'Make it an interface that extends the marker, sealed with `@phpstan-sealed`, and each class that extends it a `final readonly class` that implements it.',
            ],
            self::constructor(47, 'NoConstructor'),
            self::constructor(55, 'PublicConstructor'),
            self::constructor(60, 'ProtectedConstructor'),
            self::factoryMethod(70, 'NoFactoryMethod'),
            self::factoryMethod(75, 'NoneThatIsPublicStaticAndGivesOne'),
            [
                'An anonymous class is marked as a value, but it can have no factory method that others call.',
                127,
                'Declare a `final readonly class` with a name, a private constructor and a public static factory method.',
            ],
            self::notFinalReadonly(213, 'WithAnAttribute'),
            self::factoryMethod(217, 'GivesOnlyACollectionOfItself'),
        ]);
    }

    public function test_each_error_has_an_identifier_for_what_is_wrong(): void
    {
        $identifiers = array_map(
            static fn (Error $error): ?string => $error->getIdentifier(),
            $this->gatherAnalyserErrors([__DIR__ . '/data/closed.php']),
        );

        self::assertSame([
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.notFinalReadonly',
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.constructor',
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.factoryMethod',
        ], array_values(array_unique($identifiers)));
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/marker.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(OnlyClosedValueClassesRule::class);
    }

    /**
     * @return array{string, int, string}
     */
    private static function notFinalReadonly(int $line, string $class): array
    {
        return [
            'The value class `' . self::DATA . $class . "` isn't `final readonly`, so a subclass or a later write can change what it holds.",
            $line,
            'Declare it `final readonly class`.',
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function constructor(int $line, string $class): array
    {
        return [
            'The value class `' . self::DATA . $class . '` has no private constructor, so any code can build one that no factory method checked.',
            $line,
            'Declare a private constructor that promotes each property, and a public static factory method that calls it.',
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function factoryMethod(int $line, string $class): array
    {
        return [
            'The value class `' . self::DATA . $class . '` has no public static method that returns one, so no code outside it can build one.',
            $line,
            'Add a factory method named for its input, such as `parse()`, which returns `self`, or a failure where an argument can be wrong.',
        ];
    }
}
