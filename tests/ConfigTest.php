<?php

declare(strict_types=1);

namespace Serhii\Tests;

use Serhii\ShortNumber\Config;

final class ConfigTest extends TestCase
{
    public function testNegativeDecimalsTriggerDeprecation(): void
    {
        $deprecations = [];

        set_error_handler(function (int $errno, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);

        try {
            new Config(decimals: -1);
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $deprecations);
        $this->assertStringContainsString('v5.0.0', $deprecations[0]);
    }

    // TODO: uncomment in v5.0.0 and remove the test above
    // public function testRejectsNegativeDecimals(): void
    // {
    //     $this->expectException(InvalidArgumentException::class);
    //     $this->expectExceptionMessage('decimals must be at least 0');
    //
    //     new Config(decimals: -1);
    // }
}
