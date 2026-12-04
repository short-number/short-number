<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use InvalidArgumentException;
use LogicException;

class Lang
{
    public const DEFAULT_LANG = 'en';
    public const DEFAULT_OVERWRITES = [];

    private static string $lang = self::DEFAULT_LANG;

    /**
     * @var array<string,array<string,string>>
     */
    private static array $overwrites = self::DEFAULT_OVERWRITES;

    /**
     * Set the language by passing language short name
     * like 'en' or 'ru' as the argument.
     * Locale variants like 'ru-RU', 'en_US' or 'RU' are also accepted
     * and normalized to their two-letter language code.
     * Default language is English.
     *
     * After configureOnce(), the language is locked and cannot be changed.
     * Pass an explicit language to Number::short() instead.
     *
     * @param string $lang ISO 639-1 of the language
     * @param array<string,string>|null $overwrites
     *
     * @throws LogicException when the language is locked by configureOnce()
     */
    public static function set(string $lang, array|null $overwrites = null): void
    {
        self::assertNotLocked();

        $lang = self::normalize($lang);

        self::$lang = $lang;

        if ($overwrites !== null) {
            self::$overwrites[$lang] = $overwrites;
        }
    }

    private static function assertNotLocked(): void
    {
        if (!ConfigLock::isLocked()) {
            return;
        }

        throw new LogicException(
            '[Short Number]: Language is already locked and cannot be changed.',
        );
    }

    /**
     * Normalizes a locale variant to its two-letter language code.
     * For example, 'ru-RU' and 'RU' are normalized to 'ru'.
     *
     * @internal This method is strictly internal and may be removed at any
     * point in time. Do not call it directly.
     *
     * @throws InvalidArgumentException for malformed language codes
     */
    public static function normalize(string $lang): string
    {
        $code = strtolower(trim($lang));

        if (!self::isValidLocale($code)) {
            throw new InvalidArgumentException("[Short Number]: Unsupported language '{$lang}'");
        }

        return substr($code, 0, 2);
    }

    private static function isValidLocale(string $code): bool
    {
        if (strlen($code) < 2) {
            return false;
        }

        if (!ctype_alpha($code[0]) || !ctype_alpha($code[1])) {
            return false;
        }

        return strlen($code) === 2 || $code[2] === '-' || $code[2] === '_';
    }

    /**
     * Set the language and overwrites to the default values.
     *
     * @throws LogicException when the language is locked by configureOnce()
     */
    public static function resetToDefaults(): void
    {
        self::assertNotLocked();
        self::$lang = self::DEFAULT_LANG;
        self::$overwrites = self::DEFAULT_OVERWRITES;
    }

    public static function current(): string
    {
        return self::$lang;
    }

    /**
     * @param array<string,array<string,string>> $overwrites
     *
     * @throws LogicException when the language is locked by configureOnce()
     */
    public static function setOverwrites(array $overwrites): void
    {
        self::assertNotLocked();
        self::$overwrites = $overwrites;
    }

    /**
     * @return array<string,array<string,string>>|null
     */
    public static function getOverwrites(): array|null
    {
        return self::$overwrites;
    }

    /**
     * @return array<string,string>|null
     */
    public static function getLangOverwrites(): array|null
    {
        return self::$overwrites[self::$lang] ?? null;
    }
}
