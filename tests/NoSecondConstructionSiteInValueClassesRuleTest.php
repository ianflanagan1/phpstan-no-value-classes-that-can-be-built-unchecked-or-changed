<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\Tests;

use IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged\NoSecondConstructionSiteInValueClassesRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoSecondConstructionSiteInValueClassesRule>
 */
final class NoSecondConstructionSiteInValueClassesRuleTest extends RuleTestCase
{
    public function test_each_call_of_a_value_classs_constructor_after_the_first_in_the_class_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/types.php', __DIR__ . '/data/construction-sites.php'], [
            self::secondSite(20, 'Money'),
            self::secondSite(25, 'Money'),
            self::secondSite(35, 'Money'),
            self::secondSite(117, 'BuiltInAnAnonymousClassToo'),
        ]);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/marker.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoSecondConstructionSiteInValueClassesRule::class);
    }

    /**
     * @return array{string, int, string}
     */
    private static function secondSite(int $line, string $class): array
    {
        return [
            "The value class `IanFlanagan\\PhpstanRules\\NoValueClassesThatCanBeBuiltUncheckedOrChanged\\Tests\\data\\ConstructionSites\\{$class}` calls its constructor in more than one place, so an instance built here can miss a check made where another is built.",
            $line,
            'Call the constructor in one static method, and call that method here.',
        ];
    }
}
