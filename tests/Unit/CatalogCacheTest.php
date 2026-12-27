<?php

require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/lib/catalog.php';

final class CatalogCacheTest extends HttpTestCase
{
    private string $cacheDir;
    private ?array $previousConfig = null;
    private function resetCatalogContext(): void { (new ReflectionProperty(CatalogContext::class, 'cache'))->setValue(null, null); }
    private function cacheConfig(string $directory): void { app_config_current(array_replace(app_config_current() ?? app_config_defaults(), ['CATALOG_CACHE_DIR'=>$directory, 'CATALOG_INSTALLATION'=>'fixture'])); }

    protected function setUp(): void
    {
        self::resetDb();
        $this->previousConfig=app_config_current();
        $this->cacheDir=sys_get_temp_dir().'/catalog-fixture-'.bin2hex(random_bytes(8));
        mkdir($this->cacheDir,0700);
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
    }
    protected function tearDown(): void
    {
        $this->resetCatalogContext();
        foreach (glob($this->cacheDir.'/*') ?: [] as $path) if (is_file($path) || is_link($path)) unlink($path);
        rmdir($this->cacheDir);
        app_config_current($this->previousConfig ?? app_config_defaults());
        parent::tearDown();
    }
    private function cache(string $installation='fixture'): CatalogCache
    {
        return new CatalogCache($GLOBALS['db'],$installation,$this->cacheDir,false);
    }
    private function setPlant(string $name): void { db_exec('UPDATE kolhoz_plant SET name=? WHERE id=5',[$name]); }

    public function testWhitelistRequestCacheCommitAndRollback(): void
    {
        catalog_configure($GLOBALS['db'],'fixture',$this->cacheDir,false);
        $old=catalog('plant')[5]['name'];
        try { catalog('../kolhoz_user'); self::fail('Ожидался отказ'); } catch (InvalidArgumentException $e) { self::assertNotSame('', $e->getMessage()); }
        $this->setPlant('Synthetic direct change');
        self::assertSame($old,catalog('plant')[5]['name']);
        self::assertFalse(db_tx(function (): bool {
            $this->setPlant('Synthetic rolled back');
            catalog_invalidate_after_commit('plant');
            self::assertSame('Synthetic rolled back',catalog('plant')[5]['name']);
            return false;
        }));
        self::assertSame($old,catalog('plant')[5]['name']);
        self::assertTrue(db_tx(function (): bool {
            $this->setPlant('Synthetic committed');
            catalog_invalidate_after_commit('plant');
            catalog_invalidate_after_commit('pet');
            $this->cache()->invalidateAfterCommit('plant'); // Другой экземпляр кэша в том же пространстве имён.
            return true;
        }));
        self::assertSame('Synthetic committed',catalog('plant')[5]['name']);
        self::assertSame('Synthetic committed',$this->cache()->get('plant')[5]['name']);
    }

    public function testDisplayIsNarrowAndCacheFailureFallsBack(): void
    {
        $previousDir=getenv('CATALOG_CACHE_DIR'); $previousInstallation=getenv('CATALOG_INSTALLATION');
        putenv('CATALOG_CACHE_DIR='.$this->cacheDir); putenv('CATALOG_INSTALLATION=fixture'); $this->cacheConfig($this->cacheDir);
        try {
            $row=catalog_plant_display(5);
            self::assertSame(['id','name'],array_keys($row));
            self::assertArrayHasKey('cena',catalog_optional()->get('plant')[5]);
            self::assertNull(catalog_plant_display(999999));
            $this->resetCatalogContext();
            putenv('CATALOG_CACHE_DIR='.$this->cacheDir.'/missing'); $this->cacheConfig($this->cacheDir.'/missing');
            self::assertSame($row,catalog_plant_display(5));
            try {
                catalog_write('plant',function (): bool { $this->setPlant('Must rollback'); return true; });
                self::fail('Expected invalidation failure');
            } catch (InvalidArgumentException $e) { self::assertNotSame('',$e->getMessage()); }
            self::assertSame($row['name'],db_val('SELECT name FROM kolhoz_plant WHERE id=5'));
        } finally {
            $previousDir===false ? putenv('CATALOG_CACHE_DIR') : putenv('CATALOG_CACHE_DIR='.$previousDir);
            $previousInstallation===false ? putenv('CATALOG_INSTALLATION') : putenv('CATALOG_INSTALLATION='.$previousInstallation);
            $this->resetCatalogContext();
        }
    }

    public function testDisplayRowsReadCurrentDataInsideTransaction(): void
    {
        $previousDir=getenv('CATALOG_CACHE_DIR'); $previousInstallation=getenv('CATALOG_INSTALLATION');
        putenv('CATALOG_CACHE_DIR='.$this->cacheDir); putenv('CATALOG_INSTALLATION=fixture'); $this->cacheConfig($this->cacheDir);
        try {
            foreach (['pet','tree','soil','plant2','fish','gift'] as $name) {
                $table=CatalogCache::table($name); $id=match ($name) { 'plant2' => 277, 'gift' => 3, default => 1 };
                $old=catalog_display_rows($name)[$id];
                self::assertFalse(db_tx(static function () use ($name,$table,$id): bool {
                    self::assertGreaterThanOrEqual(0,db_exec("UPDATE `$table` SET cena=9876 WHERE id=?",[$id]));
                    self::assertSame('9876',(string)catalog_display_rows($name)[$id]['cena']);
                    return false;
                }));
                self::assertSame((string)$old['cena'],(string)catalog_display_rows($name)[$id]['cena']);
                self::assertTrue(catalog_write($name,static fn(): bool => db_exec("UPDATE `$table` SET cena=2468 WHERE id=?",[$id])>=0));
                self::assertSame('2468',(string)catalog_display_rows($name)[$id]['cena']);
            }
        } finally {
            $previousDir===false ? putenv('CATALOG_CACHE_DIR') : putenv('CATALOG_CACHE_DIR='.$previousDir);
            $previousInstallation===false ? putenv('CATALOG_INSTALLATION') : putenv('CATALOG_INSTALLATION='.$previousInstallation);
            $this->resetCatalogContext();
        }
    }

    public function testLevelReadBypassesCacheInsideTransaction(): void
    {
        $previousDir=getenv('CATALOG_CACHE_DIR'); $previousInstallation=getenv('CATALOG_INSTALLATION');
        putenv('CATALOG_CACHE_DIR='.$this->cacheDir); putenv('CATALOG_INSTALLATION=fixture'); $this->cacheConfig($this->cacheDir);
        try {
            $before=catalog_display_rows('level')[1]['rating'];
            self::assertFalse(db_tx(static function (): bool {
                db_exec('UPDATE kolhoz_level SET rating=321 WHERE id=1');
                self::assertSame('321',(string)catalog_display_rows('level')[1]['rating']);
                return false;
            }));
            self::assertSame((string)$before,(string)catalog_display_rows('level')[1]['rating']);
            self::assertTrue(catalog_write('level',static fn(): bool => db_exec('UPDATE kolhoz_level SET rating=654 WHERE id=1')>=0));
            self::assertSame('654',(string)catalog_display_rows('level')[1]['rating']);
        } finally {
            $previousDir===false ? putenv('CATALOG_CACHE_DIR') : putenv('CATALOG_CACHE_DIR='.$previousDir);
            $previousInstallation===false ? putenv('CATALOG_INSTALLATION') : putenv('CATALOG_INSTALLATION='.$previousInstallation);
            $this->resetCatalogContext();
        }
    }

    public function testSmilesCachePreservesOrderAndRollback(): void
    {
        $previousDir=getenv('CATALOG_CACHE_DIR'); $previousInstallation=getenv('CATALOG_INSTALLATION');
        putenv('CATALOG_CACHE_DIR='.$this->cacheDir); putenv('CATALOG_INSTALLATION=fixture'); $this->cacheConfig($this->cacheDir);
        try {
            db_exec("INSERT INTO kolhoz_smiles (id,name,img) VALUES (9002,':probe:','../probe.php')");
            $old=catalog_smiles_display();
            self::assertSame('../probe.php',$old[count($old)-1]['img']);
            $ids=array_map(static fn(array $row): int => (int)$row['id'],$old); $sorted=$ids; sort($sorted);
            self::assertSame($sorted,$ids);
            self::assertFalse(db_tx(function (): bool {
                self::assertTrue(catalog_write('smiles',static fn(): bool => db_exec("UPDATE kolhoz_smiles SET name=':rollback:' WHERE id=2")>=0));
                return false;
            }));
            self::assertSame($old,catalog_smiles_display());
            self::assertTrue(catalog_write('smiles',static fn(): bool => db_exec("UPDATE kolhoz_smiles SET name=':updated:' WHERE id=2")>=0));
            self::assertSame(':updated:',catalog_smiles_display()[0]['name']);
        } finally {
            $previousDir===false ? putenv('CATALOG_CACHE_DIR') : putenv('CATALOG_CACHE_DIR='.$previousDir);
            $previousInstallation===false ? putenv('CATALOG_INSTALLATION') : putenv('CATALOG_INSTALLATION='.$previousInstallation);
            $this->resetCatalogContext();
        }
    }

    public function testOldPartialPlantCacheCannotMaskFullCatalogRow(): void
    {
        $cache=$this->cache();
        $version=(new ReflectionMethod(CatalogCache::class,'version'))->invoke($cache);
        $path=(new ReflectionMethod(CatalogCache::class,'valuePath'))->invoke($cache,'plant',$version);
        $oldPath=str_replace('-v2-','-',$path);
        file_put_contents($oldPath,json_encode(['expires'=>time()+300,'rows'=>[5=>['id'=>'5','name'=>'old partial']]],JSON_THROW_ON_ERROR));
        $row=$cache->get('plant')[5];
        self::assertArrayHasKey('cena',$row);
        self::assertNotSame('old partial',$row['name']);
    }

    public function testOldApcuPartialPlantCannotMaskFullCatalogRow(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) self::markTestSkipped('APCu is disabled.');
        $cache=new CatalogCache($GLOBALS['db'],'fixture',$this->cacheDir,true);
        $version=(new ReflectionMethod(CatalogCache::class,'version'))->invoke($cache);
        $key=(new ReflectionMethod(CatalogCache::class,'apcuKey'))->invoke($cache,'plant',$version);
        apcu_store(str_replace('.v2.','.',$key),['expires'=>time()+300,'rows'=>[5=>['id'=>'5','name'=>'old partial']]],300);
        $row=$cache->get('plant')[5];
        self::assertArrayHasKey('cena',$row);
        self::assertNotSame('old partial',$row['name']);
    }

    public function testOldReaderCannotPublishIntoNewGeneration(): void
    {
        $cache=$this->cache();
        $oldRows=$cache->get('plant');
        $method=new ReflectionMethod(CatalogCache::class,'version');
        $oldVersion=$method->invoke($cache);
        self::assertTrue(db_tx(function () use ($cache): bool { $this->setPlant('Synthetic new generation'); $cache->invalidateAfterCommit('plant'); return true; }));
        $publish=new ReflectionMethod(CatalogCache::class,'publish');
        $publish->invoke($cache,'plant',$oldVersion,['expires'=>time()+300,'rows'=>$oldRows]);
        self::assertSame('Synthetic new generation',$this->cache()->get('plant')[5]['name']);
    }

    public function testExpiryAndInstallationNamespace(): void
    {
        $a=$this->cache('fixture-A'); $old=$a->get('plant')[5]['name'];
        $files=glob($this->cacheDir.'/*.json'); self::assertCount(1,$files);
        $json=json_decode(file_get_contents($files[0]),true,512,JSON_THROW_ON_ERROR);
        self::assertGreaterThanOrEqual(time()+298,$json['expires']);
        self::assertLessThanOrEqual(time()+300,$json['expires']);
        $this->setPlant('Synthetic namespace');
        self::assertSame($old,$this->cache('fixture-A')->get('plant')[5]['name']);
        self::assertSame('Synthetic namespace',$this->cache('fixture-B')->get('plant')[5]['name']);
        $json['expires']=time()-1; file_put_contents($files[0],json_encode($json,JSON_THROW_ON_ERROR));
        self::assertSame('Synthetic namespace',$this->cache('fixture-A')->get('plant')[5]['name']);
    }

    public function testCorruptCacheDoesNotBecomeCatalogData(): void
    {
        $cache=$this->cache(); $old=$cache->get('plant')[5]['name'];
        $files=glob($this->cacheDir.'/*.json'); self::assertCount(1,$files);
        file_put_contents($files[0],json_encode(['expires'=>time()+300,'rows'=>[5=>['id'=>'999','name'=>'invalid']]],JSON_THROW_ON_ERROR));
        self::assertSame($old,$this->cache()->get('plant')[5]['name']);
    }

    public function testCleanupTouchesOnlyOwnExpiredNamespace(): void
    {
        $a=$this->cache('fixture-A'); $b=$this->cache('fixture-B');
        $a->get('plant');
        $aFiles=glob($this->cacheDir.'/*.json'); self::assertCount(1,$aFiles);
        $b->get('plant');
        $all=glob($this->cacheDir.'/*.json'); self::assertCount(2,$all);
        $bFiles=array_values(array_diff($all,$aFiles));
        touch($aFiles[0],time()-601); touch($bFiles[0],time()-601);
        self::assertTrue(db_tx(function () use ($a): bool { $a->invalidateAfterCommit('plant'); return true; }));
        $a->get('plant');
        self::assertFileDoesNotExist($aFiles[0]);
        self::assertFileExists($bFiles[0]);
    }

    public function testDatabaseAndInstallationNamespacesDiffer(): void
    {
        $first=$this->cache('same-installation');
        $property=new ReflectionProperty(CatalogCache::class,'namespace');
        $firstNamespace=$property->getValue($first);
        $second=mysqli_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,'information_schema');
        self::assertInstanceOf(mysqli::class,$second);
        $original=$GLOBALS['db'];
        try {
            $GLOBALS['db']=$second;
            $other=new CatalogCache($second,'same-installation',$this->cacheDir,false);
            self::assertNotSame($firstNamespace,$property->getValue($other));
        } finally { $GLOBALS['db']=$original; $second->close(); }
        self::assertNotSame($firstNamespace,$property->getValue($this->cache('another-installation')));
    }

    public function testCacheDirectoryCannotBePublic(): void
    {
        $original=$_SERVER['DOCUMENT_ROOT'] ?? null;
        $_SERVER['DOCUMENT_ROOT']=$this->cacheDir;
        try {
            $this->expectException(InvalidArgumentException::class);
            $this->cache();
        } finally {
            if ($original===null) unset($_SERVER['DOCUMENT_ROOT']); else $_SERVER['DOCUMENT_ROOT']=$original;
        }
    }

    public function testCachePathThroughPublicSymlinkIsRejected(): void
    {
        $public=sys_get_temp_dir().'/catalog-public-'.bin2hex(random_bytes(8)); mkdir($public,0700);
        symlink($this->cacheDir,$public.'/linked');
        $original=$_SERVER['DOCUMENT_ROOT'] ?? null;
        $_SERVER['DOCUMENT_ROOT']=$public;
        try {
            $error=null;
            try { new CatalogCache($GLOBALS['db'],'fixture',$public.'/linked',false); }
            catch (InvalidArgumentException $e) { $error=$e; }
            self::assertInstanceOf(InvalidArgumentException::class,$error);
        } finally {
            if ($original===null) unset($_SERVER['DOCUMENT_ROOT']); else $_SERVER['DOCUMENT_ROOT']=$original;
            unlink($public.'/linked'); rmdir($public);
        }
    }

    public function testInvalidationOutsideTransactionIsRejected(): void
    {
        $cache=$this->cache();
        $this->expectException(LogicException::class);
        $cache->invalidateAfterCommit('plant');
    }

    public function testDirtyVersionBypassesCacheAndFixtureInvalidationRecovers(): void
    {
        $cache=$this->cache(); $cache->get('plant');
        $version=glob($this->cacheDir.'/*.version'); self::assertCount(1,$version);
        file_put_contents($version[0],'!'); $this->setPlant('Synthetic recovery');
        self::assertSame('Synthetic recovery',$cache->get('plant')[5]['name']);
        catalog_invalidate_fixture($GLOBALS['db'],'fixture',$this->cacheDir);
        self::assertSame('Synthetic recovery',$this->cache()->get('plant')[5]['name']);
    }

    public function testWriterCrashLeavesDirtyMarkerAndNeverServesStaleCache(): void
    {
        $cache=$this->cache('crash-fixture');
        $old=$cache->get('plant')[5]['name'];
        $pipes=[];
        $proc=proc_open([PHP_BINARY,__DIR__.'/../Support/catalog/crash_writer.php',$this->cacheDir], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($proc);
        try {
            self::assertSame("READY\n",fgets($pipes[1]));
            self::assertTrue(proc_terminate($proc,9));
            fclose($pipes[1]); fclose($pipes[2]); proc_close($proc); $proc=null;
            $file=glob($this->cacheDir.'/*.version'); self::assertCount(1,$file);
            self::assertSame('!',file_get_contents($file[0]));
            self::assertSame($old,$this->cache('crash-fixture')->get('plant')[5]['name']);
        } finally {
            if (is_resource($proc)) { foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_terminate($proc,9); proc_close($proc); }
        }
    }

    public function testApcuBackendHonoursVersionInvalidation(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) self::markTestSkipped('APCu для CLI не включён.');
        $cache=new CatalogCache($GLOBALS['db'],'apcu-fixture',$this->cacheDir,true);
        $old=$cache->get('plant')[5]['name'];
        self::assertSame([],glob($this->cacheDir.'/*.json'));
        $this->setPlant('Synthetic APCu');
        $other=new CatalogCache($GLOBALS['db'],'apcu-fixture',$this->cacheDir,true);
        self::assertSame($old,$other->get('plant')[5]['name']);
        self::assertTrue(db_tx(function () use ($cache): bool { $cache->invalidateAfterCommit('plant'); return true; }));
        self::assertSame('Synthetic APCu',$other->get('plant')[5]['name']);
        self::assertSame([],glob($this->cacheDir.'/*.json'));
    }

    public function testWriterBlocksOtherReaderUntilCommit(): void
    {
        $cache=$this->cache('concurrency-fixture'); $cache->get('plant');
        $proc=null; $pipes=[];
        try {
            self::assertTrue(db_tx(function () use ($cache,&$proc,&$pipes): bool {
                $this->setPlant('Synthetic after commit'); $cache->invalidateAfterCommit('plant');
                $proc=proc_open([PHP_BINARY,__DIR__.'/../Support/catalog/reader.php',$this->cacheDir], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
                self::assertIsResource($proc);
                self::assertSame("READY\n",fgets($pipes[1]));
                $read=[$pipes[1]]; $write=null; $except=null;
                self::assertSame(0,stream_select($read,$write,$except,0,250000),'Reader не должен пройти до COMMIT');
                return true;
            }));
            self::assertSame("NEW\n",stream_get_contents($pipes[1]));
            $error=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0,proc_close($proc),$error); $proc=null;
        } finally {
            if (is_resource($proc)) { foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_terminate($proc); proc_close($proc); }
        }
    }
}
