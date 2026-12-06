<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use BadMethodCallException;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Serhii\ShortNumber\Exceptions\LanguageAlreadyExistsException;
use Serhii\ShortNumber\Exceptions\LanguageNotFoundException;

/**
 * @phpstan-type LanguageOverwritesType array<non-empty-string,array<string,string>>
 */
class Lang
{
    public const string DEFAULT_LANG = 'en';
    public const array DEFAULT_OVERWRITES = [];

    /** @var non-empty-string */
    private static string $lang = self::DEFAULT_LANG;

    /**
     * @var LanguageOverwritesType
     */
    private static array $overwrites = self::DEFAULT_OVERWRITES;

    /**
     * @var array<non-empty-string,AbbreviationSet>
     */
    private static array $registeredSets = [];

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
     * @param non-empty-string $lang ISO 639-1 of the language
     *
     * @throws BadMethodCallException when called with more than one argument
     * @throws LogicException when the language is locked by configureOnce()
     * @throws InvalidArgumentException when the language code is malformed
     * @throws LanguageNotFoundException when the language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function set(string $lang): void
    {
        LangValidator::validateArguments(func_num_args());

        self::assertNotLocked();

        $lang = self::normalize($lang);
        self::resolveSet($lang);

        self::$lang = $lang;
    }

    /**
     * Register a language formula. Registration does not select it.
     * Overrides a built-in language set if one exists for the same code.
     *
     * @param non-empty-string $lang ISO 639-1 of the language
     * @param list<FormulaRule> $formula
     *
     * @throws LanguageAlreadyExistsException when the language was already registered
     * @throws InvalidArgumentException when the language code or formula is invalid
     * @throws LogicException when the language is locked by configureOnce()
     */
    public static function register(string $lang, array $formula): void
    {
        self::assertNotLocked();

        $lang = self::normalize($lang);

        if (isset(self::$registeredSets[$lang])) {
            throw new LanguageAlreadyExistsException($lang);
        }

        LangValidator::validateFormula($formula);

        usort($formula, static function (FormulaRule $a, FormulaRule $b): int {
            return $a->inputDigits <=> $b->inputDigits;
        });

        self::$registeredSets[$lang] = new AbbreviationSet($formula);
    }

    /**
     * Register a language by copying an existing language's formula
     * and optionally replacing its suffixes. Does not select it.
     *
     * @param non-empty-string $lang ISO 639-1 of the language to register
     * @param non-empty-string $from ISO 639-1 of the base language
     * @param array<string,string> $suffixes Map of base suffix to new suffix
     *
     * @throws LanguageAlreadyExistsException when the language already exists
     * @throws LanguageNotFoundException when the base language is not registered
     * @throws InvalidArgumentException when a language code or suffix is invalid
     * @throws LogicException when the language is locked by configureOnce()
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function extend(string $lang, string $from, array $suffixes = []): void
    {
        self::assertNotLocked();

        $lang = self::normalize($lang);
        $from = self::normalize($from);

        if (self::findSet($lang) !== null) {
            throw new LanguageAlreadyExistsException($lang);
        }

        $baseFormula = self::resolveSet($from)->formula;
        $formulaSuffixes = array_column($baseFormula, 'suffix');

        LangValidator::validateSuffixes($from, $suffixes, $formulaSuffixes);

        $formula = array_map(
            static fn (FormulaRule $rule): FormulaRule => new FormulaRule(
                inputDigits: $rule->inputDigits,
                integerDigits: $rule->integerDigits,
                suffix: $suffixes[$rule->suffix] ?? $rule->suffix,
                significantDigits: $rule->significantDigits,
            ),
            $baseFormula,
        );

        self::$registeredSets[$lang] = new AbbreviationSet($formula);
    }

    /**
     * @throws LogicException when the language is locked by configureOnce()
     */
    private static function assertNotLocked(): void
    {
        if (!ConfigLock::isLocked()) {
            return;
        }

        throw new LogicException(
            '[Short Number]: Languages and overwrites are locked by Number::configureOnce().',
        );
    }

    /**
     * Normalizes a locale variant to its two-letter language code.
     * For example, 'ru-RU' and 'RU' are normalized to 'ru'.
     *
     * @param non-empty-string $lang
     * @return non-empty-string
     *
     * @internal This method is strictly internal and may be removed at any
     * point in time. Do not call it directly.
     *
     * @throws InvalidArgumentException for malformed language codes
     */
    public static function normalize(string $lang): string
    {
        $lang = strtolower(trim($lang));

        LangValidator::validateLanguageCode($lang);

        return $lang[0] . $lang[1];
    }

    /**
     * Reset the language, overwrites, and registered sets to the default values.
     *
     * @throws LogicException when the language is locked by configureOnce()
     */
    public static function resetToDefaults(): void
    {
        self::assertNotLocked();
        self::$lang = self::DEFAULT_LANG;
        self::$overwrites = self::DEFAULT_OVERWRITES;
        self::$registeredSets = [];
    }

    /**
     * @return non-empty-string
     */
    public static function current(): string
    {
        return self::$lang;
    }

    /**
     * Replace all suffix overwrites across every language.
     *
     * Calling this replaces all existing overwrites, not just the ones
     * for the given languages, so call it once with the full map.
     * Use Lang::overwrite() to merge overwrites for a single language
     * without removing others.
     *
     * @param LanguageOverwritesType $overwrites
     *
     * @throws LogicException when the language is locked by configureOnce()
     * @throws InvalidArgumentException when a language code or suffix is invalid
     * @throws LanguageNotFoundException when an overwrite language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function setOverwrites(array $overwrites): void
    {
        self::assertNotLocked();

        $properOverwrites = self::normalizeOverwrites($overwrites);
        $properFormulaSuffixes = self::getProperFormulaSuffixes($properOverwrites);

        LangValidator::validateOverwrites($properOverwrites, $properFormulaSuffixes);

        self::$overwrites = $properOverwrites;
    }

    /**
     * Merge suffix overwrites for a single language.
     *
     * Keeps existing overwrites for other languages and other suffixes
     * of the same language. On duplicate suffix keys, the later call wins.
     * Passing an empty array does nothing after validating lock and language.
     *
     * @param non-empty-string $lang ISO 639-1 of the language
     * @param array<string,string> $overwrites
     *
     * @throws LogicException when the language is locked by configureOnce()
     * @throws InvalidArgumentException when the language code or a suffix is invalid
     * @throws LanguageNotFoundException when the language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function overwrite(string $lang, array $overwrites): void
    {
        self::assertNotLocked();

        $lang = self::normalize($lang);
        $formulaSuffixes = array_column(self::resolveSet($lang)->formula, 'suffix');

        LangValidator::validateSuffixes($lang, $overwrites, $formulaSuffixes);

        if ($overwrites === []) {
            return;
        }

        self::$overwrites[$lang] = array_replace(self::$overwrites[$lang] ?? [], $overwrites);
    }

    /**
     * @param LanguageOverwritesType $overwrites
     * @return LanguageOverwritesType
     *
     * @throws InvalidArgumentException when a language code is invalid
     */
    private static function normalizeOverwrites(array $overwrites): array
    {
        $result = [];

        foreach ($overwrites as $lang => $suffixes) {
            $result[self::normalize($lang)] = $suffixes;
        }

        return $result;
    }

    /**
     * @param LanguageOverwritesType $overwrites
     * @return array<non-empty-string,list<string>>
     *
     * @throws LanguageNotFoundException when an overwrite language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    private static function getProperFormulaSuffixes(array $overwrites): array
    {
        $suffixes = [];

        foreach ($overwrites as $lang => $_) {
            $formula = self::resolveSet($lang)->formula;
            $suffixes[$lang] = array_column($formula, 'suffix');
        }

        return $suffixes;
    }

    /**
     * @param non-empty-string $lang
     *
     * @internal
     *
     * @throws LanguageNotFoundException when the language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function resolveSet(string $lang): AbbreviationSet
    {
        $set = self::findSet($lang);

        if ($set !== null) {
            return $set;
        }

        throw new LanguageNotFoundException($lang);
    }

    /**
     * @param non-empty-string $lang
     *
     * @throws RuntimeException when a built-in language set fails to load
     */
    private static function findSet(string $lang): AbbreviationSet|null
    {
        if (isset(self::$registeredSets[$lang])) {
            return self::$registeredSets[$lang];
        }

        try {
            return (new SetLoader())->load($lang);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * @return LanguageOverwritesType
     */
    public static function getOverwrites(): array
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
