<?php

declare(strict_types=1);

namespace Serhii\Tests;

use BadMethodCallException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Serhii\ShortNumber\Exceptions\LanguageAlreadyExistsException;
use Serhii\ShortNumber\Exceptions\LanguageNotFoundException;
use Serhii\ShortNumber\Exceptions\MissingRuleException;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\Lang;
use Serhii\ShortNumber\Number;

final class LangTest extends TestCase
{
    public function testSetRequiresRegisteredLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Lang::set('xx');
    }

    public function testSetRejectsRemovedSecondArgument(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('Lang::setOverwrites()');
        Lang::set('en', ['k' => 'kilo']);
    }

    public function testSetOverwritesAreIndependentOfLanguageSelection(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);
        Lang::set('ru');
        Lang::set('en');

        $this->assertSame('1kilo', Number::short(1000));
    }

    public function testRegisterMakesFormulaAvailableWithoutSelectingIt(): void
    {
        Lang::register('xx', $this->customFormula());

        $this->assertSame('en', Lang::current());

        Lang::set('xx');
        $this->assertSame('1xk', Number::short(1500));
    }

    public function testRegisterRejectsExistingBuiltInLanguage(): void
    {
        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::register('en', $this->customFormula());
    }

    public function testRegisterRejectsLanguageRegisteredPreviously(): void
    {
        Lang::register('xx', $this->customFormula());

        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::register('xx', $this->customFormula());
    }

    public function testRegisteredFormulaUsesSameMissingRuleBehavior(): void
    {
        Lang::register('xx', [
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'xk'),
        ]);

        Lang::set('xx');

        $this->expectException(MissingRuleException::class);
        Number::short(10_000);
    }

    public function testSetOverwritesRejectsUnknownLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Lang::setOverwrites(['xx' => ['k' => 'xk']]);
    }

    public function testSetOverwritesRejectsUnknownSuffix(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::setOverwrites(['en' => ['K' => 'kilo']]);
    }

    public function testOverwriteAppliesToAllRulesUsingSameSuffix(): void
    {
        Lang::setOverwrites(['en' => ['k' => ' thousand']]);

        $this->assertSame('1 thousand', Number::short(1000));
        $this->assertSame('12 thousand', Number::short(12_345));
        $this->assertSame('123 thousand', Number::short(123_456));
    }

    public function testOverwritesDoNotChain(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'm', 'm' => 'M']]);
        $this->assertSame('1m', Number::short(1000));
    }

    public function testSetOverwritesReplacesPreviousOverwrites(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);
        Lang::setOverwrites(['en' => ['m' => 'million']]);

        $this->assertSame('1k', Number::short(1000));
        $this->assertSame('1million', Number::short(1_000_000));
    }

    public function testEmptyOverwritesClearPreviousOverwrites(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);
        Lang::setOverwrites([]);

        $this->assertSame('1k', Number::short(1000));
    }

    public function testFailedOverwriteValidationLeavesPreviousOverwritesIntact(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);

        try {
            Lang::setOverwrites(['en' => ['k' => 'thousand'], 'xx' => ['k' => 'xk']]);
            $this->fail('Expected unknown language exception');
        } catch (LanguageNotFoundException) {
            $this->assertSame('1kilo', Number::short(1000));
        }
    }

    public function testOverwritesWorkWithRegisteredLanguages(): void
    {
        Lang::register('xx', $this->customFormula());
        Lang::setOverwrites(['xx' => ['xk' => 'xK']]);
        Lang::set('xx');

        $this->assertSame('1xK', Number::short(1500));
    }

    #[DataProvider('provideLocaleVariants')]
    public function testLocaleVariantsResolveToTheirLanguage(string $lang, string $expect, int $number): void
    {
        Lang::set($lang);
        $this->assertSame($expect, Number::short($number));
        $this->assertSame(substr(strtolower($lang), 0, 2), Lang::current());
    }

    public static function provideLocaleVariants(): array
    {
        return [
            ['RU', '2тыс', 2000],
            ['ru-RU', '2тыс', 2000],
            ['ru_RU', '2тыс', 2000],
            ['en_US', '2k', 2000],
            ['uk-UA', '2тис', 2000],
            ['zh-Hans-CN', '2万', 20000],
            ['ja_JP', '2万', 20000],
        ];
    }

    #[DataProvider('provideMalformedLanguages')]
    public function testMalformedLanguagesThrowsException(string $lang): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::set($lang);
    }

    public static function provideMalformedLanguages(): array
    {
        return [
            [''],
            ['   '],
            ['e'],
            ['12'],
            ['e1'],
            ['1e'],
            ['en.US'],
            ['russian'],
            ['я'],
        ];
    }

    public function testLocaleWithWhitespaceIsNormalized(): void
    {
        Lang::set('  ru-RU  ');

        $this->assertSame('ru', Lang::current());
        $this->assertSame('2тыс', Number::short(2000));
    }

    public function testRegisterNormalizesLocaleVariant(): void
    {
        Lang::register('XX-YY', $this->customFormula());
        Lang::set('xx');

        $this->assertSame('1xk', Number::short(1500));
    }

    public function testRegisterRejectsMalformedLanguageCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::register('invalid', $this->customFormula());
    }

    public function testSetOverwritesNormalizesLocaleKeys(): void
    {
        Lang::setOverwrites(['EN-US' => ['k' => 'kilo']]);
        $this->assertSame('1kilo', Number::short(1000));
    }

    public function testSetOverwritesRejectsMalformedLanguageKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::setOverwrites(['english' => ['k' => 'kilo']]);
    }

    public function testGetLangOverwritesReturnsOverwritesForCurrentLanguageOnly(): void
    {
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);

        $this->assertSame(['k' => 'kilo'], Lang::getLangOverwrites());

        Lang::set('ru');

        $this->assertNull(Lang::getLangOverwrites());
    }

    public function testResetToDefaultsClearsLanguageAndOverwrites(): void
    {
        Lang::set('ru');
        Lang::setOverwrites(['ru' => ['тыс' => ' тысяч']]);

        Lang::resetToDefaults();

        $this->assertSame('en', Lang::current());
        $this->assertSame([], Lang::getOverwrites());
        $this->assertNull(Lang::getLangOverwrites());
    }

    /**
     * @return list<FormulaRule>
     */
    private function customFormula(): array
    {
        return [
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'xk'),
            new FormulaRule(inputDigits: 5, integerDigits: 2, suffix: 'xk'),
            new FormulaRule(inputDigits: 6, integerDigits: 3, suffix: 'xk'),
            new FormulaRule(inputDigits: 7, integerDigits: 1, suffix: 'xm'),
        ];
    }
}
