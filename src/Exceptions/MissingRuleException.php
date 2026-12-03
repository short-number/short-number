<?php

declare(strict_types=1);

namespace Serhii\ShortNumber\Exceptions;

use Exception;

final class MissingRuleException extends Exception
{
    public function __construct(int $inputDigits)
    {
        parent::__construct("No formula rule for numbers with {$inputDigits} digits");
    }
}
