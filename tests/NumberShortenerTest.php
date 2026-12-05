<?php

declare(strict_types=1);

namespace Serhii\Tests;

use Serhii\ShortNumber\AbbreviationSet;
use Serhii\ShortNumber\Config;
use Serhii\ShortNumber\Exceptions\MissingRuleException;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\NumberShortener;
use Serhii\ShortNumber\SetLoader;

final class NumberShortenerTest extends TestCase
{
    public function testThrowsWhenSetHasNoRuleForNumberLength(): void
    {
        $this->expectException(MissingRuleException::class);
        $this->expectExceptionMessage('No formula rule for numbers with 5 digits');

        $set = new AbbreviationSet([
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'k'),
        ]);

        $this->shorten(10000, $set);
    }

    public function testFormatsNumberWhenRulesAreOutOfOrder(): void
    {
        $set = new AbbreviationSet([
            new FormulaRule(inputDigits: 5, integerDigits: 2, suffix: 'k'),
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'k'),
        ]);

        $this->assertSame('9k', $this->shorten(9999, $set));
    }

    public function testFormatsNineteenDigitNumber(): void
    {
        $set = (new SetLoader())->load('en');

        $this->assertSame('9qi', $this->shorten(9223372036854775807, $set));
    }

    public function testThrowsWhenFormulaSetIsEmpty(): void
    {
        $this->expectException(MissingRuleException::class);
        $this->expectExceptionMessage('No formula rule for numbers with 1 digits');

        $this->shorten(5, new AbbreviationSet([]));
    }

    public function testReturnsOriginalDigitsBelowThresholdWhenRulesAreOutOfOrder(): void
    {
        $set = new AbbreviationSet([
            new FormulaRule(inputDigits: 5, integerDigits: 2, suffix: 'k'),
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'k'),
        ]);

        $this->assertSame('999', $this->shorten(999, $set));
        $this->assertSame('-999', $this->shorten(-999, $set));
    }

    private function shorten(int $number, AbbreviationSet $set): string
    {
        return (new NumberShortener($number, $set, new Config()))->shorten();
    }
}
