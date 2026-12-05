<?php

declare(strict_types=1);

namespace Serhii\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Serhii\ShortNumber\SetLoader;

final class SetLoaderTest extends TestCase
{
    public function testLoadsBuiltInSetAndCachesInstance(): void
    {
        $loader = new SetLoader();

        $first = $loader->load('en');
        $second = $loader->load('en');

        $this->assertSame($first, $second);
    }

    #[DataProvider('provideMalformedCodes')]
    public function testRejectsMalformedLanguageCode(string $lang): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SetLoader())->load($lang);
    }

    public static function provideMalformedCodes(): array
    {
        return [
            [''],
            ['e'],
            ['EN'],
            ['english'],
            ['../en'],
            ['e1'],
            ['en-US'],
        ];
    }

    public function testRejectsNonExistentLanguageSet(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SetLoader())->load('xx');
    }
}
