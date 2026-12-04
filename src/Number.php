<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Serhii\ShortNumber\Exceptions\LanguageNotFoundException;
use Serhii\ShortNumber\Exceptions\MissingRuleException;

final class Number
{
    /**
     * @var array<string,AbbreviationSet>
     */
    private static array $cache;

    private SetLoader $setLoader;
    private Config $config;

    private static self|null $instance = null;

    private function __construct()
    {
        $this->setLoader = new SetLoader();
        $this->config = new Config();
    }

    public static function singleton(): self
    {
        return self::$instance ?? (self::$instance = new self());
    }

    /**
     * Converts given number to its short representation form
     * based on the language.
     * If the number is negative, the minus sign is included.
     * For example, for most languages, the number 1721 will be
     * converted to '1k'. Unless you overwrite the output suffix.
     *
     * Built-in sets cover every PHP int, up to PHP_INT_MAX (19 digits).
     *
     * Pass a language code to use it for this call only, without
     * changing the configured language.
     *
     * @param non-empty-string|null $lang
     *
     * @throws InvalidArgumentException when the language code is malformed
     * @throws LanguageNotFoundException when the language is not registered
     * @throws MissingRuleException when the language has no rule for the number's digit count
     * @throws RuntimeException when a built-in language set fails to load
     */
    public static function short(int $number, string|null $lang = null): string
    {
        return self::singleton()->process($number, $lang);
    }

    /**
     * Sets the configuration. Can be called multiple times until
     * the configuration is locked with configureOnce().
     *
     * @throws LogicException when the configuration is already locked
     */
    public static function configure(Config $config): void
    {
        $instance = self::singleton();
        $instance->assertConfigNotLocked();
        $instance->config = $config;
    }

    /**
     * Sets the configuration and prevents any further changes.
     * This also locks the language and translation overwrites, so
     * use the language argument of Number::short() for per-call overrides.
     *
     * @throws LogicException when the configuration is already locked
     */
    public static function configureOnce(Config $config): void
    {
        $instance = self::singleton();
        $instance->assertConfigNotLocked();
        $instance->config = $config;
        ConfigLock::lock();
    }

    /**
     * @throws LogicException when the configuration is already locked
     */
    private function assertConfigNotLocked(): void
    {
        if (!ConfigLock::isLocked()) {
            return;
        }

        throw new LogicException(
            '[Short Number]: Configuration is already set and cannot be changed.',
        );
    }

    /**
     * @param non-empty-string|null $lang
     *
     * @throws InvalidArgumentException when the language code is malformed
     * @throws LanguageNotFoundException when the language is not registered
     * @throws MissingRuleException when the language has no rule for the number's digit count
     * @throws RuntimeException when a built-in language set fails to load
     */
    private function process(int $number, string|null $lang): string
    {
        $lang = $lang === null ? Lang::current() : Lang::normalize($lang);
        $overwrites = Lang::getOverwrites()[$lang] ?? null;
        $set = Lang::getRegisteredSet($lang) ?? $this->loadCached($lang);

        $shortener = new NumberShortener($number, $set, $this->config, $overwrites);

        return $shortener->shorten();
    }

    /**
     * @param non-empty-string $lang
     *
     * @throws LanguageNotFoundException when the language is not registered
     * @throws RuntimeException when a built-in language set fails to load
     */
    private function loadCached(string $lang): AbbreviationSet
    {
        try {
            return self::$cache[$lang] ??= $this->setLoader->load($lang);
        } catch (InvalidArgumentException) {
            throw new LanguageNotFoundException($lang);
        }
    }
}
