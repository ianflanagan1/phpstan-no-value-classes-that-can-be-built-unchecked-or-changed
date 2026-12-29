<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoValueClassesThatCanBeBuiltUncheckedOrChanged;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports each call of a value class's constructor after the first in the class. One place that
 * builds every instance is one place for the check that each has passed.
 *
 * @implements Rule<InClassNode>
 */
final readonly class NoSecondConstructionSiteInValueClassesRule implements Rule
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

        $errors = [];

        foreach (array_slice(self::constructionsOf($class->getName(), $node->getOriginalNode()), 1) as $construction) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                'The value class `%s` calls its constructor in more than one place, so an instance built here can miss a check made where another is built.',
                $class->getDisplayName(),
            ))
                ->identifier('noValueClassesThatCanBeBuiltUncheckedOrChanged.constructionSite')
                ->line($construction->getStartLine())
                ->tip('Call the constructor in one static method, and call that method here.')
                ->build();
        }

        return $errors;
    }

    /**
     * Each `new` of the class in its body, in order. In an anonymous class there, `self` and
     * `static` are the anonymous class.
     *
     * @return list<New_>
     */
    private static function constructionsOf(string $className, Node $declaration): array
    {
        $finder = new NodeFinder();
        $ofAnonymous = [];

        foreach ($finder->findInstanceOf($declaration, New_::class) as $new) {
            if ($new->class instanceof Class_) {
                $ofAnonymous = [...$ofAnonymous, ...$finder->findInstanceOf($new->class->stmts, New_::class)];
            }
        }

        $constructions = [];

        foreach ($finder->findInstanceOf($declaration, New_::class) as $new) {
            $names = in_array($new, $ofAnonymous, strict: true) ? [$className] : [$className, 'self', 'static'];

            if ($new->class instanceof Name && in_array($new->class->toLowerString(), array_map(strtolower(...), $names), strict: true)) {
                $constructions[] = $new;
            }
        }

        return $constructions;
    }
}
