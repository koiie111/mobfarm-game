<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/catalog_image.php';

final class CatalogImageTest extends TestCase
{
    public function testExistingAndMissingCatalogImages(): void
    {
        self::assertSame('images/fish/4.png', catalog_image('fish', 4));
        self::assertSame('images/fish/1.png', catalog_image('fish', 1));
        self::assertSame('images/works/1.png', catalog_image('works', 1));
        self::assertSame('images/recipes/286.png', catalog_image('recipes', 286));
        self::assertSame('images/noimage.svg', catalog_image('plants', 282));
        self::assertSame('images/plants/286.png', catalog_image('plants', 286));
        self::assertSame('images/noimage.svg', catalog_image('recipes', 999999));
        self::assertFileExists(__DIR__ . '/../../images/noimage.svg');
    }

    public function testCatalogCannotEscapeWhitelist(): void
    {
        foreach ([null, '', '0', '-1', '../4', '4.png', '4e0', 4.0, true] as $id) {
            self::assertSame('images/noimage.svg', catalog_image('fish', $id));
        }
        self::assertSame('images/noimage.svg', catalog_image('../fish', 4));
    }

    public function testOnlyExistingImageSmiliesAreReturned(): void
    {
        self::assertSame('images/smiles/super.gif', catalog_smile_image('super.gif'));
        foreach (['sss.php', 'sbs.php', '.htaccess', '../super.gif', 'missing.gif', 'super.gif.php', null] as $name) {
            self::assertSame('images/noimage.svg', catalog_smile_image($name));
        }
    }
}
