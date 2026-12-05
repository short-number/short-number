<?php

declare(strict_types=1);

namespace Serhii\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Serhii\ShortNumber\Exceptions\LanguageNotFoundException;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\Lang;
use Serhii\ShortNumber\Number;

final class LanguageIsolationTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testLanguageIsScopedToTheCall(): void
    {
        // A previous request on a long-running worker switched to Russian.
        Lang::set('ru');

        // The next request must be able to ask for English explicitly.
        $this->assertSame('5m', Number::short(5_935_235, 'en'));
        $this->assertSame('5млн', Number::short(5_935_235, 'ru'));
        $this->assertSame('5m', Number::short(5_935_235, 'en'));
    }

    #[RunInSeparateProcess]
    public function testExplicitLanguageDoesNotChangeSharedState(): void
    {
        Lang::set('en');

        $this->assertSame('5млн', Number::short(5_935_235, 'ru'));
        $this->assertSame('en', Lang::current());
        $this->assertSame('5m', Number::short(5_935_235));
    }

    #[RunInSeparateProcess]
    public function testNullLanguageUsesTheConfiguredLanguage(): void
    {
        Lang::set('ru');

        $this->assertSame('5млн', Number::short(5_935_235));
        $this->assertSame('5млн', Number::short(5_935_235, null));
    }

    #[RunInSeparateProcess]
    public function testExplicitLanguageUsesSharedOverwritesForThatLanguage(): void
    {
        Lang::setOverwrites(['ru' => ['млн' => ' миллионов']]);
        Lang::set('ru');

        $this->assertSame('5 миллионов', Number::short(5_935_235, 'ru'));
        $this->assertSame('5m', Number::short(5_935_235, 'en'));
    }

    #[RunInSeparateProcess]
    public function testExplicitLanguageAcceptsLocaleVariants(): void
    {
        $this->assertSame('5млн', Number::short(5_935_235, 'ru-RU'));
    }

    #[RunInSeparateProcess]
    public function testMalformedExplicitLanguageIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Number::short(5_935_235, 'russian');
    }

    #[RunInSeparateProcess]
    public function testOverwritesRejectUnknownLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Lang::setOverwrites(['xx' => ['m' => ' xmil']]);
    }

    #[RunInSeparateProcess]
    public function testUnregisteredExplicitLanguageThrowsLanguageNotFoundException(): void
    {
        $this->expectException(LanguageNotFoundException::class);
        Number::short(5_935_235, 'xx');
    }

    #[RunInSeparateProcess]
    public function testExplicitLanguageWorksWithCustomRegisteredLanguage(): void
    {
        Lang::register('xx', [
            new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'xk'),
        ]);

        $this->assertSame('1xk', Number::short(1500, 'xx'));
        $this->assertSame('en', Lang::current());
    }
}
