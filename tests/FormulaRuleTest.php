<?php

declare(strict_types=1);

namespace Serhii\Tests;

use InvalidArgumentException;
use Serhii\ShortNumber\Config;
use Serhii\ShortNumber\FormulaRule;

final class FormulaRuleTest extends TestCase
{
    public function testTruncatesToSignificantDigitsUsingConfiguredSeparator(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 2,
        );

        $actual = $rule->formatNumber('19999', new Config(decimalsSeparator: ','));

        $this->assertSame('1,9', $actual);
    }

    public function testExplicitDecimalsOverwritesSignificantDigits(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 2,
        );

        $this->assertSame('1.99', $rule->formatNumber('19999', new Config(decimals: 2)));
    }

    public function testExplicitZeroDecimalsDisableSignificantDigits(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 2,
        );

        $this->assertSame('1', $rule->formatNumber('19999', new Config(decimals: 0)));
    }

    public function testUsesConfiguredDecimalsWhenSignificantDigitsAreNotSet(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 2,
            suffix: '万',
        );

        $this->assertSame('12.34', $rule->formatNumber('12345', new Config(decimals: 2)));
    }

    public function testReturnsIntegerWhenSignificantDigitsDoNotIncludeFractionalDigits(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 1,
        );

        $this->assertSame('1', $rule->formatNumber('19999', new Config()));
    }

    public function testTrimsTrailingZerosFromFraction(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 3,
        );

        $this->assertSame('1.2', $rule->formatNumber('12000', new Config()));
    }

    public function testPadsFractionWithZerosToConfiguredDecimals(): void
    {
        $rule = new FormulaRule(
            inputDigits: 4,
            integerDigits: 1,
            suffix: 'k',
        );

        $this->assertSame('1.2340', $rule->formatNumber('1234', new Config(decimals: 4)));
    }

    public function testUsesConfiguredSeparatorWithExplicitDecimals(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 2,
            suffix: '万',
        );

        $actual = $rule->formatNumber('12345', new Config(decimals: 2, decimalsSeparator: ','));

        $this->assertSame('12,34', $actual);
    }

    public function testRejectsZeroLeadingDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('integerDigits must be at least 1');

        new FormulaRule(
            inputDigits: 5,
            integerDigits: 0,
            suffix: '万',
        );
    }

    public function testRejectsIntegerDigitsGreaterThanInputDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('integerDigits cannot be greater than inputDigits');

        new FormulaRule(
            inputDigits: 4,
            integerDigits: 5,
            suffix: 'k',
        );
    }

    public function testRejectsZeroSignificantDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('significantDigits must be at least 1');

        new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: 0,
        );
    }

    public function testRejectsNegativeSignificantDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('significantDigits must be at least 1');

        new FormulaRule(
            inputDigits: 5,
            integerDigits: 1,
            suffix: '万',
            significantDigits: -1,
        );
    }

    public function testRejectsNegativeIntegerDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('integerDigits must be at least 1');

        new FormulaRule(
            inputDigits: 5,
            integerDigits: -1,
            suffix: '万',
        );
    }

    public function testSignificantDigitsSmallerThanIntegerDigitsZerosRemainingIntegerDigits(): void
    {
        $rule = new FormulaRule(
            inputDigits: 5,
            integerDigits: 2,
            suffix: '万',
            significantDigits: 1,
        );

        $this->assertSame('10', $rule->formatNumber('19999', new Config()));
    }

    public function testSignificantDigitsGreaterThanInputDigitsRetainsAllDigits(): void
    {
        $rule = new FormulaRule(
            inputDigits: 4,
            integerDigits: 1,
            suffix: 'k',
            significantDigits: 6,
        );

        $this->assertSame('1.234', $rule->formatNumber('1234', new Config()));
    }

    public function testIntegerDigitsEqualToInputDigitsPadsDecimalsWithZeros(): void
    {
        $rule = new FormulaRule(
            inputDigits: 4,
            integerDigits: 4,
            suffix: 'x',
        );

        $this->assertSame('1234', $rule->formatNumber('1234', new Config()));
        $this->assertSame('1234.00', $rule->formatNumber('1234', new Config(decimals: 2)));
    }
}
