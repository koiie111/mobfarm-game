<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/catalog.php';

final class CatalogPureTest extends TestCase
{
    public function testWhitelistRejectsOtherTables(): void
    {
        self::assertSame('kolhoz_plant', CatalogCache::table('plant'));
        self::assertSame('kolhoz_smiles', CatalogCache::table('smiles'));
        $this->expectException(InvalidArgumentException::class);
        CatalogCache::table('kolhoz_user');
    }

    public function testCacheConfigurationUsesApplicationConfig(): void
    {
        $config=app_config_load('/nonexistent/catalog-test', ['CATALOG_CACHE_DIR'=>'/tmp/catalog', 'CATALOG_INSTALLATION'=>'fixture']);
        self::assertSame('/tmp/catalog',$config['CATALOG_CACHE_DIR']);
        self::assertSame('fixture',$config['CATALOG_INSTALLATION']);
    }

    public function testValueValidationRejectsExpiredAndMismatchedRows(): void
    {
        $validate=new ReflectionMethod(CatalogCache::class,'validValue');
        self::assertTrue($validate->invoke(null,['expires'=>time()+100,'rows'=>[3=>['id'=>'3','name'=>'fixture']]]));
        self::assertFalse($validate->invoke(null,['expires'=>time()-1,'rows'=>[]]));
        self::assertFalse($validate->invoke(null,['expires'=>time()+100,'rows'=>[3=>['id'=>'4']]]));
    }
    public function testVersionLockRejectsSymlinkWithoutChangingTarget(): void
    {
        $dir=sys_get_temp_dir().'/catalog-pure-'.bin2hex(random_bytes(8));
        mkdir($dir,0700);
        $target=$dir.'/target';
        file_put_contents($target,'не изменять');
        $link=$dir.'/catalog-fixture.version';
        symlink($target,$link);
        try {
            $cache=(new ReflectionClass(CatalogCache::class))->newInstanceWithoutConstructor();
            (new ReflectionProperty(CatalogCache::class,'directory'))->setValue($cache,$dir);
            (new ReflectionProperty(CatalogCache::class,'namespace'))->setValue($cache,'fixture');
            try { (new ReflectionMethod(CatalogCache::class,'lockVersion'))->invoke($cache); self::fail('Ссылка принята'); }
            catch (RuntimeException $e) { self::assertStringContainsString('ссылка',$e->getMessage()); }
            self::assertSame('не изменять',file_get_contents($target));
        } finally {
            unlink($link); unlink($target); rmdir($dir);
        }
    }
}
