<?php

declare(strict_types=1);

namespace Serhii\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Serhii\ShortNumber\Lang;
use Serhii\ShortNumber\Number;

final class LangTest extends TestCase
{
    #[DataProvider('provideCurrentLanguageOverwrites')]
    public function testCurrentLanguageOverwrites(string $expect, int $number, array $overwrites): void
    {
        Lang::set('en', overwrites: $overwrites);
        $this->assertSame($expect, Number::short($number));
    }

    public static function provideCurrentLanguageOverwrites(): array
    {
        return [
            ['1kilo', 1000, ['k' => 'kilo']],
            ['33k', 33000, ['k' => 'k']],
            ['123 kilo', 123456, ['k' => ' kilo']],
            ['-1kilo', -1123, ['k' => 'kilo']],
            ['-33k', -33193, ['k' => 'k']],
            ['-123 kilo', -123654, ['k' => ' kilo']],
            ['1thousand', 1000, ['k' => 'thousand', 't' => 'trillion']],
        ];
    }

    #[DataProvider('provideSetOverwrites')]
    public function testSetOverwrites(string $expect, int $number, string $lang, array $overwrites): void
    {
        Lang::set($lang);
        Lang::setOverwrites($overwrites);
        $this->assertSame($expect, Number::short($number));
    }

    public static function provideSetOverwrites(): array
    {
        return [
            ['1kilo', 1000, 'en', ['en' => ['k' => 'kilo']]],
            ['2тыс', 2000, 'ru', ['en' => ['k' => '']]],
            ['11т', 11000, 'ru', ['en' => ['k' => 'k'], 'ru' => ['тыс' => 'т']]],
            ['10 тысяч', 10000, 'ru', ['ru' => ['тыс' => ' тысяч']]],
            ['9', 9000, 'ru', ['ru' => ['тыс' => '']]],
            ['-1kilo', -1000, 'en', ['en' => ['k' => 'kilo']]],
            ['-2тыс', -2999, 'ru', ['en' => ['k' => '']]],
            ['-11т', -11111, 'ru', ['en' => ['k' => 'k'], 'ru' => ['тыс' => 'т']]],
            ['-10 тысяч', -10923, 'ru', ['ru' => ['тыс' => ' тысяч']]],
            ['-9', -9923, 'ru', ['ru' => ['тыс' => '']]],
        ];
    }

    public function testEmptyArrayOverwritesReplaceExistingSuffixes(): void
    {
        Lang::set('en', overwrites: ['k' => 'thousand']);
        $this->assertSame('1thousand', Number::short(1000));

        Lang::set('en', overwrites: []);
        $this->assertSame('1k', Number::short(1000));
    }

    public function testSetWithoutOverwritesLeavesPreviousOverwrites(): void
    {
        Lang::set('en', overwrites: ['k' => 'thousand']);
        Lang::set('en');
        $this->assertSame('1thousand', Number::short(1000));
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

    public function testLocaleVariantWithOverwritesWorks(): void
    {
        Lang::set('ru-RU', ['тыс' => ' тысяч']);
        $this->assertSame('10 тысяч', Number::short(10000));
    }

    public function testLocaleVariantWithOverwritesWorksWhenCalledWithTwoLetters(): void
    {
        Lang::set('xx-YY', ['k' => ' KK']);
        Lang::set('xx');
        $this->assertSame('10 KK', Number::short(10000));
    }

    public function testCustomOverwritesOnlyCareAboutFirstTwoLetters(): void
    {
        Lang::set('xx-YY', ['k' => ' K1']);
        $this->assertSame('10 K1', Number::short(10000));

        Lang::set('xx-QQ', ['k' => ' K2']);
        $this->assertSame('10 K2', Number::short(10000));

        Lang::set('xx');
        $this->assertSame('10 K2', Number::short(10000));

        Lang::set('xx-YY');
        $this->assertSame('10 K2', Number::short(10000));
    }

    public function testNonExistedLanguageWithOverwritesWorks(): void
    {
        Lang::set('xx', ['k' => ' tsd']);
        $this->assertSame('1 tsd', Number::short(1000));

        Lang::set('cc', ['k' => ' tsd', 'm' => ' mil']);
        $this->assertSame('1 mil', Number::short(1_000_000));
    }

    public function testFallbackSetIsNotCachedUnderUnknownLanguageCode(): void
    {
        Lang::set('xx', ['k' => ' tsd']);
        $this->assertSame('1 tsd', Number::short(1000));

        Lang::resetToDefaults();
        Lang::set('xx');

        $this->expectException(InvalidArgumentException::class);
        Number::short(1000);
    }

    public function testNonExistedLanguageWithoutOverwriteIsRejected(): void
    {
        Lang::set('xx');

        $this->expectException(InvalidArgumentException::class);
        Number::short(1000);
    }

    #[DataProvider('provideMalformedLanguages')]
    public function testMalformedLanguagesFallBackToEnglishWithDeprecation(string $lang): void
    {
        $deprecations = [];

        set_error_handler(function (int $errno, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);

        try {
            Lang::set($lang);
            $this->assertSame('en', Lang::current());
            $this->assertSame('1k', Number::short(1000));
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $deprecations);
        $this->assertStringContainsString('v5.0.0', $deprecations[0]);
    }

    public static function provideMalformedLanguages(): array
    {
        return [
            ['../sets/zh'],
            ['xxx'],
            ['russian'],
            ['ru RU'],
            ['1u-RU'],
            [''],
        ];
    }

    public function testMalformedLanguageWithOverwritesFallsBackToEnglish(): void
    {
        set_error_handler(static fn (): bool => true, E_USER_DEPRECATED);

        try {
            Lang::set('xxx', ['k' => ' tsd']);
        } finally {
            restore_error_handler();
        }

        $this->assertSame('1 tsd', Number::short(1000));
    }
}
