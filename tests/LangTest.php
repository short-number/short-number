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
        $this->expectExceptionMessage('Lang::overwrite() or Lang::setOverwrites()');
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

    public function testRegisterOverridesExistingBuiltInLanguage(): void
    {
        Lang::register('en', $this->customFormula());
        $this->assertSame('1xk', Number::short(1500));
    }

    public function testRegisterOverridesBuiltInLanguageViaLocaleVariant(): void
    {
        Lang::register('en-GB', $this->customFormula());
        $this->assertSame('1xk', Number::short(1500));
    }

    public function testRegisterRejectsBuiltInLanguageRegisteredTwice(): void
    {
        Lang::register('en', $this->customFormula());

        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::register('en-GB', $this->customFormula());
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

    public function testOverwritesUseRegisteredFormulaWhenOverridingBuiltInLanguage(): void
    {
        Lang::register('en', $this->customFormula());
        Lang::overwrite('en', ['xk' => 'xK']);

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

    public function testRegisterRejectsEmptyFormula(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::register('xx', []);
    }

    public function testRegisterRejectsDuplicateInputDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Lang::register('xx', [
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'x'),
            new FormulaRule(inputDigits: 4, integerDigits: 2, suffix: 'y'),
        ]);
    }

    public function testRegisterSortsFormulaByInputDigits(): void
    {
        Lang::register('xx', [
            new FormulaRule(inputDigits: 6, integerDigits: 3, suffix: 'xk'),
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'xk'),
            new FormulaRule(inputDigits: 5, integerDigits: 2, suffix: 'xk'),
        ]);

        $inputDigits = array_column(Lang::resolveSet('xx')->formula, 'inputDigits');

        $this->assertSame([4, 5, 6], $inputDigits);
        $this->assertSame('1xk', Number::short(1500, 'xx'));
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

    public function testResetToDefaultsClearsRegisteredSets(): void
    {
        Lang::register('xx', $this->customFormula());
        Lang::register('en', $this->customFormula());

        Lang::resetToDefaults();

        $this->assertSame('1k', Number::short(1000, 'en'));

        $this->expectException(LanguageNotFoundException::class);
        Lang::set('xx');
    }

    public function testOverwriteAppliesSuffixForSingleLanguage(): void
    {
        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
    }

    public function testOverwriteKeepsOverwritesForOtherLanguages(): void
    {
        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        Lang::overwrite('uk', ['тис' => ' тисяч']);

        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
        $this->assertSame('2 тисяч', Number::short(2000, 'uk'));
        $this->assertSame('2k', Number::short(2000, 'en'));
    }

    public function testOverwriteMergesSuffixesForSameLanguage(): void
    {
        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        Lang::overwrite('ru', ['млн' => ' миллионов']);

        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
        $this->assertSame('2 миллионов', Number::short(2_000_000, 'ru'));
    }

    public function testOverwriteLaterCallWinsOnSameSuffixKey(): void
    {
        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        Lang::overwrite('ru', ['тыс' => ' тыс.']);

        $this->assertSame('2 тыс.', Number::short(2000, 'ru'));
    }

    public function testOverwriteMergesIntoExistingSetOverwrites(): void
    {
        Lang::setOverwrites([
            'ru' => ['тыс' => ' тысяч'],
            'uk' => ['тис' => ' тисяч'],
        ]);

        Lang::overwrite('ru', ['млн' => ' миллионов']);

        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
        $this->assertSame('2 миллионов', Number::short(2_000_000, 'ru'));
        $this->assertSame('2 тисяч', Number::short(2000, 'uk'));
    }

    public function testSetOverwritesReplacesOverwritesAddedByOverwrite(): void
    {
        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        Lang::setOverwrites(['uk' => ['тис' => ' тисяч']]);

        $this->assertSame('2тыс', Number::short(2000, 'ru'));
        $this->assertSame('2 тисяч', Number::short(2000, 'uk'));
    }

    public function testOverwriteNormalizesLocaleVariants(): void
    {
        Lang::overwrite('RU-ru', ['тыс' => ' тысяч']);
        Lang::overwrite('  ru_RU  ', ['млн' => ' миллионов']);

        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
        $this->assertSame('2 миллионов', Number::short(2_000_000, 'ru'));
    }

    public function testOverwriteIsIndependentOfLanguageSelection(): void
    {
        Lang::overwrite('en', ['k' => 'kilo']);
        Lang::set('ru');
        Lang::set('en');

        $this->assertSame('1kilo', Number::short(1000));
    }

    public function testOverwriteWorksWithRegisteredLanguages(): void
    {
        Lang::register('xx', $this->customFormula());

        Lang::overwrite('xx', ['xk' => 'xK']);
        Lang::overwrite('xx', ['xm' => 'xM']);

        $this->assertSame('1xK', Number::short(1500, 'xx'));
        $this->assertSame('1xM', Number::short(1_500_000, 'xx'));
    }

    public function testOverwriteDoesNotChainAcrossMergedCalls(): void
    {
        Lang::overwrite('en', ['k' => 'm']);
        Lang::overwrite('en', ['m' => 'M']);

        $this->assertSame('1m', Number::short(1000));
        $this->assertSame('1M', Number::short(1_000_000));
    }

    public function testOverwriteWithEmptyArrayIsNoOp(): void
    {
        Lang::overwrite('ru', []);
        $this->assertSame([], Lang::getOverwrites());

        Lang::overwrite('ru', ['тыс' => ' тысяч']);
        Lang::overwrite('ru', []);

        $this->assertSame('2 тысяч', Number::short(2000, 'ru'));
    }

    public function testOverwriteWithEmptyArrayStillRejectsUnknownLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Lang::overwrite('xx', []);
    }

    public function testOverwriteRejectsUnknownLanguageAndKeepsExistingOverwrites(): void
    {
        Lang::overwrite('en', ['k' => 'kilo']);

        try {
            Lang::overwrite('xx', ['k' => 'xk']);
            $this->fail('Expected unknown language exception');
        } catch (LanguageNotFoundException) {
            $this->assertSame('1kilo', Number::short(1000));
        }
    }

    public function testOverwriteRejectsMalformedLanguageAndKeepsExistingOverwrites(): void
    {
        Lang::overwrite('en', ['k' => 'kilo']);

        try {
            Lang::overwrite('english', ['k' => 'thousand']);
            $this->fail('Expected malformed language exception');
        } catch (InvalidArgumentException) {
            $this->assertSame('1kilo', Number::short(1000));
        }
    }

    public function testOverwriteRejectsUnknownSuffixAndKeepsExistingOverwrites(): void
    {
        Lang::overwrite('en', ['k' => 'kilo']);

        try {
            Lang::overwrite('en', ['k' => 'thousand', 'K' => 'bad']);
            $this->fail('Expected unknown suffix exception');
        } catch (InvalidArgumentException) {
            $this->assertSame('1kilo', Number::short(1000));
        }
    }

    public function testExtendCreatesLanguageFromBuiltInWithSuffixReplacements(): void
    {
        Lang::extend('xx', from: 'en', suffixes: ['k' => ' Tsd.', 'm' => ' Mio.']);

        $this->assertSame('en', Lang::current());
        $this->assertSame('1k', Number::short(1000, 'en'));
        $this->assertSame('1 Tsd.', Number::short(1000, 'xx'));
        $this->assertSame('2 Mio.', Number::short(2_000_000, 'xx'));
        $this->assertSame('3b', Number::short(3_000_000_000, 'xx'));
    }

    public function testExtendWithoutSuffixesCopiesBaseFormula(): void
    {
        Lang::extend('xx', from: 'en');

        $this->assertSame('1k', Number::short(1000, 'xx'));
        $this->assertSame('2m', Number::short(2_000_000, 'xx'));
    }

    public function testExtendPreservesSignificantDigits(): void
    {
        Lang::extend('xx', from: 'zh', suffixes: ['万' => 'w']);
        $this->assertSame('1.2w', Number::short(12345, 'xx'));
    }

    public function testExtendFromRegisteredAndExtendedLanguages(): void
    {
        Lang::register('xx', $this->customFormula());
        Lang::extend('yy', from: 'xx', suffixes: ['xk' => 'yk']);
        Lang::extend('zz', from: 'yy', suffixes: ['yk' => 'zk']);

        $this->assertSame('1yk', Number::short(1000, 'yy'));
        $this->assertSame('1xm', Number::short(1_000_000, 'yy'));
        $this->assertSame('1zk', Number::short(1000, 'zz'));
        $this->assertSame('1xm', Number::short(1_000_000, 'zz'));
    }

    public function testExtendNormalizesLocaleVariants(): void
    {
        Lang::extend('XX-YY', from: 'EN-US', suffixes: ['k' => ' Tsd.']);
        $this->assertSame('1 Tsd.', Number::short(1000, 'xx'));
    }

    public function testExtendDoesNotInheritBaseOverwritesAndSupportsOwnOverwrites(): void
    {
        Lang::overwrite('en', ['k' => 'kilo', 'm' => 'mega']);
        Lang::extend('xx', from: 'en', suffixes: ['k' => ' Tsd.']);

        $this->assertSame('1 Tsd.', Number::short(1000, 'xx'));
        $this->assertSame('2m', Number::short(2_000_000, 'xx'));

        Lang::overwrite('xx', [' Tsd.' => ' tausend']);

        $this->assertSame('1 tausend', Number::short(1000, 'xx'));
        $this->assertSame('1kilo', Number::short(1000, 'en'));
    }

    public function testExtendRejectsBuiltInLanguage(): void
    {
        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::extend('en', from: 'zh', suffixes: ['万' => 'w']);
    }

    public function testExtendRejectsBuiltInLanguageAcrossLocaleVariants(): void
    {
        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::extend('en-US', from: 'en', suffixes: ['k' => 'kilo']);
    }

    public function testExtendRejectsDuplicateRegistration(): void
    {
        Lang::extend('xx', from: 'en', suffixes: ['k' => ' Tsd.']);

        $this->expectException(LanguageAlreadyExistsException::class);
        Lang::extend('xx-YY', from: 'en', suffixes: ['k' => ' Tsd.']);
    }

    public function testExtendRejectsMalformedTargetLanguage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::extend('invalid', from: 'en', suffixes: ['k' => ' Tsd.']);
    }

    public function testExtendRejectsMalformedBaseLanguage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::extend('xx', from: 'english', suffixes: ['k' => ' Tsd.']);
    }

    public function testExtendRejectsUnregisteredBaseLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Lang::extend('xy', from: 'xx', suffixes: ['k' => ' Tsd.']);
    }

    public function testExtendRejectsUnknownSuffix(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Lang::extend('xx', from: 'en', suffixes: ['K' => ' Tsd.']);
    }

    public function testExtendIsClearedByResetToDefaults(): void
    {
        Lang::extend('xx', from: 'en', suffixes: ['k' => ' Tsd.']);
        Lang::resetToDefaults();

        $this->expectException(LanguageNotFoundException::class);
        Lang::set('xx');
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
