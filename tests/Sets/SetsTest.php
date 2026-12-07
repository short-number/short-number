<?php

declare(strict_types=1);

namespace Serhii\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Serhii\ShortNumber\FormulaRule;
use Serhii\ShortNumber\SetLoader;

final class SetsTest extends TestCase
{
    #[DataProvider('provideLanguages')]
    public function testRulesAreSortedByInputDigits(string $lang): void
    {
        $inputDigits = $this->inputDigits($lang);

        $sorted = $inputDigits;
        sort($sorted);

        $this->assertSame($sorted, $inputDigits, "Set '{$lang}' is not sorted by inputDigits");
    }

    #[DataProvider('provideLanguages')]
    public function testRulesHaveUniqueInputDigits(string $lang): void
    {
        $inputDigits = $this->inputDigits($lang);

        $this->assertSame(
            array_values(array_unique($inputDigits)),
            $inputDigits,
            "Set '{$lang}' has duplicate inputDigits",
        );
    }

    /**
     * @param non-empty-string $lang
     *
     * @return list<int>
     */
    private function inputDigits(string $lang): array
    {
        $formula = (new SetLoader())->load($lang)->formula;

        return array_values(array_map(
            static fn (FormulaRule $rule): int => $rule->inputDigits,
            $formula,
        ));
    }

    public static function provideLanguages(): array
    {
        $languages = array_map(
            static fn (string $path): string => basename($path, '.php'),
            glob(__DIR__ . '/../../sets/*.php') ?: [],
        );

        return array_map(static fn (string $lang): array => [$lang], $languages);
    }
}
