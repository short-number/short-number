<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

use InvalidArgumentException;
use LogicException;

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
     */
    public static function short(int $number, string|null $lang = null): string
    {
        return self::singleton()->process($number, $lang);
    }

    /**
     * Sets the configuration. Can be called multiple times until
     * the configuration is locked with configureOnce().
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

    private function assertConfigNotLocked(): void
    {
        if (!ConfigLock::isLocked()) {
            return;
        }

        throw new LogicException(
            '[Short Number]: Configuration is already set and cannot be changed.',
        );
    }

    private function process(int $number, string|null $lang): string
    {
        $lang = $lang === null ? Lang::current() : Lang::normalize($lang);
        $overwrites = Lang::getOverwrites()[$lang] ?? null;
        $set = $this->loadSetForLang($lang, $overwrites);

        $shortener = new NumberShortener($number, $set, $this->config, $overwrites);

        return $shortener->shorten();
    }

    /**
     * @param array<string,string>|null $overwrites
     */
    private function loadSetForLang(string $lang, array|null $overwrites): AbbreviationSet
    {
        try {
            return $this->loadCached($lang);
        } catch (InvalidArgumentException $e) {
            if ($overwrites === null) {
                throw $e;
            }

            // Fall back to the default language. It is cached under its own key,
            // so the unknown code is never treated as supported later.
            return $this->loadCached(Lang::DEFAULT_LANG);
        }
    }

    private function loadCached(string $lang): AbbreviationSet
    {
        return self::$cache[$lang] ??= $this->setLoader->load($lang);
    }
}
