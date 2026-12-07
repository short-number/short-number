<?php

declare(strict_types=1);

namespace Serhii\ShortNumber\Exceptions;

final class MissingRuleException extends ShortNumberException
{
    public function __construct(int $inputDigits)
    {
        parent::__construct("No formula rule for numbers with {$inputDigits} digits");
    }
}
