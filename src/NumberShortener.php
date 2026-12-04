<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use Serhii\ShortNumber\Exceptions\MissingRuleException;

/**
 * @internal
 */
final class NumberShortener
{
    /**
     * @param array<string,string>|null $overwrites
     */
    public function __construct(
        private readonly int $number,
        private readonly AbbreviationSet $set,
        private readonly Config $config,
        private readonly array|null $overwrites = null,
    ) {
    }

    /**
     * @throws MissingRuleException
     */
    public function shorten(): string
    {
        $digits = (string) $this->number;
        $absolute = $this->number < 0 ? substr($digits, 1) : $digits;
        $length = strlen($absolute);

        if ($this->isBelowShorteningThreshold($length)) {
            return $digits;
        }

        $formula = $this->resolveFormula($length);
        $sign = $this->number < 0 ? '-' : '';

        return $sign . $this->compose(
            $formula->formatNumber($absolute, $this->config),
            $formula->suffix,
        );
    }

    private function isBelowShorteningThreshold(int $length): bool
    {
        $smallestInputDigits = $this->smallestInputDigits();

        return $smallestInputDigits !== null && $length < $smallestInputDigits;
    }

    private function smallestInputDigits(): int|null
    {
        $inputDigits = array_map(
            static fn (FormulaRule $rule): int => $rule->inputDigits,
            $this->set->formula,
        );

        return $inputDigits === [] ? null : min($inputDigits);
    }

    /**
     * @throws MissingRuleException
     */
    private function resolveFormula(int $length): FormulaRule
    {
        foreach ($this->set->formula as $rule) {
            if ($rule->inputDigits === $length) {
                return $rule;
            }
        }

        throw new MissingRuleException($length);
    }

    private function compose(string $coefficient, string $suffix): string
    {
        return $coefficient . $this->config->suffixSeparator . $this->localize($suffix);
    }

    private function localize(string $text): string
    {
        $overwrites = $this->overwrites;

        if (is_array($overwrites) && array_key_exists($text, $overwrites)) {
            $text = (string) $overwrites[$text];
        }

        return $this->config->upperCase ? mb_strtoupper($text) : $text;
    }
}
