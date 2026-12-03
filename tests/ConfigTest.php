<?php

declare(strict_types=1);

namespace Serhii\Tests;

use InvalidArgumentException;
use Serhii\ShortNumber\Config;

final class ConfigTest extends TestCase
{
    public function testRejectsNegativeDecimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('decimals must be at least 0');

        new Config(decimals: -1);
    }
}
