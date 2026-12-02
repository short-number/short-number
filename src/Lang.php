<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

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
     * Malformed codes fall back to English and trigger a deprecation
     * notice until v5.0.0.
     * Default language is English.
     *
     * @param string $lang ISO 639-1 of the language
     * @param array<string,string>|null $overwrites
     */
    public static function set(string $lang, array|null $overwrites = null): void
    {
        $lang = self::normalize($lang);

        self::$lang = $lang;

        if ($overwrites !== null) {
            self::$overwrites[$lang] = $overwrites;
        }
    }

    private static function normalize(string $lang): string
    {
        $code = strtolower(trim($lang));

        if (self::isValidLocale($code)) {
            return substr($code, 0, 2);
        }

        trigger_error(
            "[Short Number]: Language code '{$lang}' is malformed and will throw "
            . 'InvalidArgumentException in v5.0.0. Falling back to English.',
            E_USER_DEPRECATED,
        );

        // if (!self::isValidLocale($code)) {
        //     throw new InvalidArgumentException("[Short Number]: Unsupported language '{$lang}'");
        // }

        // return substr($code, 0, 2);

        // TODO: replace deprecation with throw InvalidArgumentException in v5.0.0
        return self::DEFAULT_LANG;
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
     */
    public static function resetToDefaults(): void
    {
        self::$lang = self::DEFAULT_LANG;
        self::$overwrites = self::DEFAULT_OVERWRITES;
    }

    public static function current(): string
    {
        return self::$lang;
    }

    /**
     * @param array<string,array<string,string>> $overwrites
     */
    public static function setOverwrites(array $overwrites): void
    {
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
