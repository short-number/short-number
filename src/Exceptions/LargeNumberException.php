<?php

declare(strict_types=1);

namespace Serhii\ShortNumber\Exceptions;

use Exception;

/**
 * @deprecated This exception is never thrown since v4.8.0. This library
 * now supports any integers from PHP_MIN_INT up to PHP_MAX_INT.
 * Remove any references to it because it will be removed in v5.0.0.
 */
final class LargeNumberException extends Exception
{
    public function __construct(int|string $number)
    {
        parent::__construct("Number {$number} is too large to process");
    }
}
