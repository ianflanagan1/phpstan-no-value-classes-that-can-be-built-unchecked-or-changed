# phpstan-no-value-classes-that-can-be-built-unchecked-or-changed

Three PHPStan rules that report a class marked as a value that could be built unchecked, changed once built, or not compared by its properties. A value is a class that implements an interface of your choice, such as `IanFlanagan\PhpResultType\Value`.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-value-classes-that-can-be-built-unchecked-or-changed
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the package is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-value-classes-that-can-be-built-unchecked-or-changed/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## Settings

Name the interface that marks a value, in full with no leading backslash. There is no default, and PHPStan stops with an error until it is set. Where no class implements the interface, the rules report nothing.

```neon
parameters:
    noValueClassesThatCanBeBuiltUncheckedOrChanged:
        marker: IanFlanagan\PhpResultType\Value
```

## What it reports

Each class, not an interface or enum, that implements the marker, directly or through another interface. The class itself, at the first of these that is wrong:

| Identifier | Reports |
|---|---|
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.notFinalReadonly` | A class that isn't declared `final readonly`, an abstract or anonymous one among them |
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.constructor` | A class whose constructor isn't private, or that has none |
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.factoryMethod` | A class with no public static method that returns it: alone, in a union, or in a `Success`, such as `Success<self>`, as [php-facts-method-kinds](https://github.com/ianflanagan1/php-facts-method-kinds) decides |

And, whatever is wrong with the class:

| Identifier | Reports |
|---|---|
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.constructionSite` | Each `new self`, `new static` or `new` with the class's name after the first in the class |
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.hiddenProperty` | A private or protected property |
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.nullableProperty` | A property whose type is nullable, or is an array or generic class of a nullable type, such as `list<?string>` |
| `noValueClassesThatCanBeBuiltUncheckedOrChanged.heldType` | A property that is, or holds in an array or as a type argument, an object that is neither a value nor an enum: a closure, `DateTimeImmutable` or another class of PHP's or a package's, or a class of the project's with no mark |

```php
final readonly class Delivery implements Value
{
    /**
     * @param list<?string> $notes
     */
    private function __construct(
        public string $address,          // allowed
        public array $notes,             // reported: nullableProperty
        public DateTimeImmutable $at,    // reported: heldType
        private int $attempts,           // reported: hiddenProperty
    ) {}
```

## What it allows

- a property of any interface that extends the marker, sealed or not, and of any enum, marked or not
- a property whose type is a template type, such as `T $value` in `Success<T>`, even where `T` may be null or anything at all: the type argument is checked in each value class that holds a `Success<…>`. A template type bounded by a class that is no value, such as `T of DateTimeImmutable`, is reported.
- a constructor called once, in a private static method that the factory methods call
- static properties, which are no part of a value

## What it doesn't find

- an object in a property typed `mixed`, `callable` or `array` with no element type
- a changed copy made with `clone`
- a property inherited from a parent class that isn't marked

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan, PHPUnit and Infection, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The tests in `tests/` are built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
