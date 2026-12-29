<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests;

use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\NoUncheckedPropertiesInValueClassesRule;
use Override;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoUncheckedPropertiesInValueClassesRule>
 */
final class NoUncheckedPropertiesInValueClassesRuleTest extends RuleTestCase
{
    private const string DATA = 'IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests\data\Properties\\';

    public function test_a_property_that_is_hidden_can_be_null_or_holds_an_object_that_is_no_value_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/types.php', __DIR__ . '/data/properties.php'], [
            self::nullable(33, 'declared'),
            self::hidden(47, 'Reported', 'hidden'),
            self::hidden(48, 'Reported', 'shielded'),
            self::nullable(49, 'nullable'),
            self::nullable(50, 'union'),
            self::nullable(51, 'list'),
            self::nullable(52, 'shape'),
            self::nullable(53, 'items'),
            self::holds(54, 'at', 'DateTimeImmutable'),
            self::holds(55, 'moments', 'DateTimeImmutable'),
            self::holds(56, 'changing', 'DateTime'),
            self::holds(57, 'bounded', 'T of DateTimeImmutable'),
            self::holds(58, 'function', 'Closure'),
            self::holds(59, 'unmarked', self::DATA . 'Unmarked'),
            self::holds(60, 'interface', self::DATA . 'UnmarkedInterface'),
            self::holds(61, 'shapeOrTime', 'DateTime'),
            self::holds(62, 'several', 'DateTime'),
            self::holds(62, 'several', self::DATA . 'Unmarked'),
            self::nullable(63, 'outer'),
            self::holds(63, 'outer', 'ArrayObject<int, DateTime|null>'),
            self::holds(64, 'iterable', self::DATA . 'Unmarked'),
            self::holds(65, 'object', 'object'),
            self::nullable(66, 'both'),
            self::holds(66, 'both', 'DateTime'),
            self::hidden(67, 'Reported', 'hiddenAndUnmarked'),
            self::holds(67, 'hiddenAndUnmarked', self::DATA . 'Unmarked'),
            self::hidden(123, 'Shared', 'size'),
            self::holds(128, 'on', 'DateTimeImmutable'),
            self::holds(151, 'function', 'Closure'),
        ]);
    }

    public function test_each_error_has_an_identifier_for_what_is_wrong(): void
    {
        $identifiers = array_map(
            static fn (Error $error): ?string => $error->getIdentifier(),
            $this->gatherAnalyserErrors([__DIR__ . '/data/properties.php']),
        );

        self::assertSame([
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.hiddenProperty',
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.nullableProperty',
            'noValueClassesThatCanBeBuiltUncheckedOrChanged.heldType',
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
        return self::getContainer()->getByType(NoUncheckedPropertiesInValueClassesRule::class);
    }

    /**
     * @return array{string, int, string}
     */
    private static function hidden(int $line, string $class, string $property): array
    {
        return [
            'The value class `' . self::DATA . "{$class}` hides its property `\${$property}`, which is part of what it is: equality compares public properties alone.",
            $line,
            "Make it public. The class is readonly, so reading it can't change it.",
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function nullable(int $line, string $property): array
    {
        return [
            "`\${$property}` can hold null, which doesn't say why nothing is there.",
            $line,
            'Give it a sealed interface with a class for each case, absence among them, such as `Delivered` and `NotDelivered`, or an enum where the cases hold nothing.',
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function holds(int $line, string $property, string $type): array
    {
        return [
            "`\${$property}` holds `{$type}`, which isn't marked as a value: it may change, and equality can't compare what it holds.",
            $line,
            "Hold a value class or an enum. For a class of PHP's or a package's, hold its data, such as a timestamp for a `DateTimeImmutable`. Where the type is a value of this project's, mark it.",
        ];
    }
}
