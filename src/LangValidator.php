<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use BadMethodCallException;
use InvalidArgumentException;

/**
 * @internal
 * @phpstan-import-type LanguageOverwritesType from Lang
 */
final class LangValidator
{
    /**
     * @throws BadMethodCallException when called with more than one argument
     */
    public static function validateArguments(int $args): void
    {
        if ($args <= 1) {
            return;
        }

        throw new BadMethodCallException(
            '[Short Number]: Lang::set() no longer accepts overwrites in v5.0.0. '
            . 'Use Lang::overwrite() or Lang::setOverwrites() to customize suffixes, '
            . 'or Lang::register() to define a language.',
        );
    }

    /**
     * @param LanguageOverwritesType $overwrites
     * @param array<non-empty-string,list<string>> $properFormulaSuffixes
     *
     * @throws InvalidArgumentException when an overwrite uses an undefined suffix
     */
    public static function validateOverwrites(array $overwrites, array $properFormulaSuffixes): void
    {
        foreach ($overwrites as $lang => $suffixes) {
            self::validateSuffixes(
                $lang,
                $suffixes,
                $properFormulaSuffixes[$lang],
            );
        }
    }

    /**
     * @param non-empty-string $lang
     * @param array<string,string> $overwrites
     * @param list<string> $formulaSuffixes
     *
     * @throws InvalidArgumentException when a suffix is not used by the language
     */
    public static function validateSuffixes(string $lang, array $overwrites, array $formulaSuffixes): void
    {
        foreach ($overwrites as $suffix => $_) {
            if (in_array($suffix, $formulaSuffixes, true)) {
                continue;
            }

            throw new InvalidArgumentException("Suffix '{$suffix}' is not used by language '{$lang}'.");
        }
    }

    /**
     * @param string $lang Could be an empty string.
     *
     * @throws InvalidArgumentException for malformed language codes
     */
    public static function validateLanguageCode(string $lang): void
    {
        if (self::isValidLocale($lang)) {
            return;
        }

        throw new InvalidArgumentException("[Short Number]: Unsupported language '{$lang}'");
    }

    /**
     * @param list<FormulaRule> $formula
     *
     * @throws InvalidArgumentException when the formula is invalid
     */
    public static function validateFormula(array $formula): void
    {
        if ($formula === []) {
            throw new InvalidArgumentException('[Short Number]: Formula cannot be empty.');
        }

        $seen = [];

        foreach ($formula as $rule) {
            if (isset($seen[$rule->inputDigits])) {
                throw new InvalidArgumentException(
                    "[Short Number]: Duplicate formula rule for {$rule->inputDigits} digits.",
                );
            }

            $seen[$rule->inputDigits] = true;
        }
    }

    /**
     * @param string $lang Could be an empty string.
     */
    private static function isValidLocale(string $lang): bool
    {
        if (strlen($lang) < 2) {
            return false;
        }

        if (!ctype_alpha($lang[0]) || !ctype_alpha($lang[1])) {
            return false;
        }

        return strlen($lang) === 2 || $lang[2] === '-' || $lang[2] === '_';
    }
}
