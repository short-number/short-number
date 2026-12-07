<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use InvalidArgumentException;
use RuntimeException;

final class SetLoader
{
    /**
     * @var array<non-empty-string,AbbreviationSet>
     */
    private static array $cache = [];

    /**
     * @param non-empty-string $lang
     *
     * @throws InvalidArgumentException when the language set does not exist
     * @throws RuntimeException when a language set cannot be loaded
     */
    public function load(string $lang): AbbreviationSet
    {
        if (isset(self::$cache[$lang])) {
            return self::$cache[$lang];
        }

        if (preg_match('/\A[a-z]{2}\z/', $lang) !== 1) {
            throw new InvalidArgumentException("[Short Number]: Unsupported language '{$lang}'");
        }

        $path = __DIR__ . "/../sets/{$lang}.php";

        if (!is_file($path)) {
            throw new InvalidArgumentException("[Short Number]: Unsupported language '{$lang}'");
        }

        $set = require $path;

        if (!$set instanceof AbbreviationSet) {
            throw new RuntimeException("[Short Number]: Failed to load set from {$path}");
        }

        return self::$cache[$lang] = $set;
    }
}
