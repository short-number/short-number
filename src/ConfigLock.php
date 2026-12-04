<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

/**
 * @internal
 */
final class ConfigLock
{
    private static bool $locked = false;

    public static function lock(): void
    {
        self::$locked = true;
    }

    public static function isLocked(): bool
    {
        return self::$locked;
    }
}
