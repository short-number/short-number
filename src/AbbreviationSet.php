<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

final readonly class AbbreviationSet
{
    /**
     * @param list<FormulaRule> $formula
     */
    public function __construct(public array $formula)
    {
    }
}
