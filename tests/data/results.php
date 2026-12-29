<?php

// Stands in for php-result-type, which needs a newer PHP than this package supports. Keep each
// class's name and type parameter the same as there.

namespace IanFlanagan\PhpResultType;

/**
 * @template-covariant T
 */
final readonly class Success
{
}

/**
 * @template-covariant E
 */
final readonly class Failure
{
}
