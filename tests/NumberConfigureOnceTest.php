<?php

declare(strict_types=1);

namespace Serhii\Tests;

use LogicException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Serhii\ShortNumber\Config;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\Lang;
use Serhii\ShortNumber\Number;

final class NumberConfigureOnceTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testConfigureCanBeCalledMultipleTimes(): void
    {
        Number::configure(new Config(decimals: 1));
        Number::configure(new Config(decimals: 2));

        $this->assertSame('5.93m', Number::short(5_935_235));
    }

    #[RunInSeparateProcess]
    public function testConfigureOnceAppliesConfiguration(): void
    {
        Number::configureOnce(new Config(decimals: 1));
        $this->assertSame('5.9m', Number::short(5_935_235));
    }

    #[RunInSeparateProcess]
    public function testConfigureOnceCanOverwriteConfigurationSetByConfigure(): void
    {
        Number::configure(new Config(decimals: 1));
        Number::configureOnce(new Config(decimals: 2));

        $this->assertSame('5.93m', Number::short(5_935_235));
    }

    #[RunInSeparateProcess]
    public function testConfigureThrowsAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config(decimals: 1));

        $this->expectException(LogicException::class);
        Number::configure(new Config(decimals: 2));
    }

    #[RunInSeparateProcess]
    public function testConfigureOnceThrowsWhenCalledAgain(): void
    {
        Number::configureOnce(new Config(decimals: 1));

        $this->expectException(LogicException::class);
        Number::configureOnce(new Config(decimals: 2));
    }

    #[RunInSeparateProcess]
    public function testLanguageCannotBeChangedAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config(decimals: 1));

        $this->expectException(LogicException::class);
        Lang::set('ru');
    }

    #[RunInSeparateProcess]
    public function testOverwritesCannotBeChangedAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config());

        $this->expectException(LogicException::class);
        Lang::setOverwrites(['en' => ['k' => 'kilo']]);
    }

    #[RunInSeparateProcess]
    public function testOverwriteCannotBeCalledAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config());

        $this->expectException(LogicException::class);
        Lang::overwrite('en', ['k' => 'kilo']);
    }

    #[RunInSeparateProcess]
    public function testResetToDefaultsIsRejectedAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config());

        $this->expectException(LogicException::class);
        Lang::resetToDefaults();
    }

    #[RunInSeparateProcess]
    public function testRegisterIsRejectedAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config());

        $this->expectException(LogicException::class);
        $rule = new FormulaRule(inputDigits: 4, integerDigits: 1, suffix: 'xk');

        Lang::register('xx', [$rule]);
    }

    #[RunInSeparateProcess]
    public function testExtendIsRejectedAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config());

        $this->expectException(LogicException::class);
        Lang::extend('xx', from: 'en', suffixes: ['k' => ' Tsd.']);
    }

    #[RunInSeparateProcess]
    public function testPerCallLanguageStillWorksAfterConfigureOnce(): void
    {
        Number::configureOnce(new Config(decimals: 1));

        $this->assertSame('5.9m', Number::short(5_935_235));
        $this->assertSame('5.9млн', Number::short(5_935_235, 'ru'));
        $this->assertSame('593.5万', Number::short(5_935_235, 'ja'));
    }
}
