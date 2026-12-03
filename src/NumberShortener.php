<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use Serhii\ShortNumber\Exceptions\LargeNumberException;
use Serhii\ShortNumber\Exceptions\MissingRuleException;

/**
 * @internal
 */
final class NumberShortener
{
    /**
     * Longest input supported by the built-in sets,
     * the length of PHP_INT_MAX on 64-bit.
     */
    private const MAX_INPUT_DIGITS = 19;

    public function __construct(
        private readonly string $number,
        private readonly AbbreviationSet $set,
        private readonly Config $config,
    ) {
    }

    /**
     * @throws LargeNumberException
     * @throws MissingRuleException
     */
    public function shorten(): string
    {
        $length = strlen($this->number);

        if ($length > self::MAX_INPUT_DIGITS) {
            throw new LargeNumberException($this->number);
        }

        if ($this->isBelowShorteningThreshold($length)) {
            return $this->number;
        }

        $formula = $this->resolveFormula($length);

        return $this->compose(
            $formula->formatNumber($this->number, $this->config),
            $formula->suffix,
        );
    }

    private function isBelowShorteningThreshold(int $length): bool
    {
        $firstRule = $this->set->formula[0] ?? null;

        return $firstRule instanceof FormulaRule && $length < $firstRule->inputDigits;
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
        $overwrites = Lang::getLangOverwrites();

        if (is_array($overwrites) && array_key_exists($text, $overwrites)) {
            $text = (string) $overwrites[$text];
        }

        return $this->config->upperCase ? mb_strtoupper($text) : $text;
    }
}
