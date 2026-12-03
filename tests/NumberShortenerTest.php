<?php

declare(strict_types=1);

namespace Serhii\Tests;

use Serhii\ShortNumber\AbbreviationSet;
use Serhii\ShortNumber\Config;
use Serhii\ShortNumber\Exceptions\LargeNumberException;
use Serhii\ShortNumber\Exceptions\MissingRuleException;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\NumberShortener;
use Serhii\ShortNumber\SetLoader;

final class NumberShortenerTest extends TestCase
{
    public function testThrowsWhenNumberHasMoreDigitsThanAnyRule(): void
    {
        $this->expectException(LargeNumberException::class);
        $this->shorten('12345678901234567890', (new SetLoader())->load('en'));
    }

    public function testThrowsWhenSetHasNoRuleForNumberLength(): void
    {
        $this->expectException(MissingRuleException::class);
        $this->expectExceptionMessage('No formula rule for numbers with 5 digits');

        $set = new AbbreviationSet([
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'k'),
        ]);

        $this->shorten('10000', $set);
    }

    public function testFormatsNineteenDigitNumber(): void
    {
        $set = (new SetLoader())->load('en');

        $this->assertSame('9qi', $this->shorten('9223372036854775807', $set));
    }

    private function shorten(string $number, AbbreviationSet $set): string
    {
        return (new NumberShortener($number, $set, new Config()))->shorten();
    }
}
