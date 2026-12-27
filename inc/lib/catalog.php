<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/** Кэш запроса и версионированный кэш APCu/файлов для открытых справочников. */
final class CatalogCache
{
    private const TABLES = [
        'plant' => 'kolhoz_plant', 'pet' => 'kolhoz_pet', 'tree' => 'kolhoz_tree',
        'level' => 'kolhoz_level', 'soil' => 'kolhoz_soil', 'plant2' => 'kolhoz_plant2',
        'fish' => 'kolhoz_fish', 'smiles' => 'kolhoz_smiles', 'gift' => 'kolhoz_gift',
    ];
    private const TTL = 300;
    private string $namespace;
    private string $directory;
    private bool $apcu;
    private bool $pending = false;
    /** @var array<string,bool> */
    private static array $pendingNamespaces = [];
    /** @var array<string,array{version:string,expires:int,rows:array<int|string,array<string,mixed>>}> */
    private array $request = [];

    public function __construct(private mysqli $db, string $installation, string $directory, bool $preferApcu = true)
    {
        if ($installation === '' || strlen($installation) > 256) throw new InvalidArgumentException('Требуется непустой идентификатор установки.');
        if (($GLOBALS['db'] ?? null) !== $db) throw new LogicException('Каталог должен использовать соединение db_tx.');
        $resolved=realpath($directory);
        if ($resolved===false || !is_dir($resolved) || !is_writable($resolved)) throw new InvalidArgumentException('Нужен закрытый каталог кэша вне сайта.');
        $app=realpath(dirname(__DIR__,2));
        $docRoot=(string)($_SERVER['DOCUMENT_ROOT'] ?? '');
        $document=$docRoot!=='' ? (realpath($docRoot) ?: null) : null;
        $requested=self::absoluteLexical($directory);
        foreach (array_filter([$app,$document]) as $public) {
            foreach ([$requested,$resolved] as $path) {
                if ($path===$public || str_starts_with($path, rtrim($public,'/').'/')) throw new InvalidArgumentException('Каталог кэша не должен находиться в DocumentRoot или приложении.');
            }
        }
        $perms=fileperms($resolved);
        if ($perms===false || ($perms & 0077)!==0) throw new InvalidArgumentException('Каталог кэша должен быть закрыт для других пользователей.');
        $result=$db->query('SELECT DATABASE() AS db_name, @@server_uuid AS server_uuid');
        if (!$result instanceof mysqli_result) throw new RuntimeException('Не удалось определить базу и сервер каталога.');
        $identity=$result->fetch_assoc(); $result->free();
        if (!$identity || !$identity['db_name'] || !$identity['server_uuid']) throw new RuntimeException('Не удалось определить базу и сервер каталога.');
        $this->namespace=hash('sha256', json_encode([$installation,$identity['server_uuid'],$identity['db_name']],JSON_THROW_ON_ERROR));
        $this->directory=$resolved;
        $this->apcu=$preferApcu && function_exists('apcu_enabled') && apcu_enabled();
    }

    private static function absoluteLexical(string $path): string
    {
        if (!str_starts_with($path,'/')) {
            $cwd=getcwd();
            if ($cwd===false) throw new InvalidArgumentException('Не удалось определить путь каталога кэша.');
            $path=$cwd.'/'.$path;
        }
        $parts=[];
        foreach (explode('/',$path) as $part) {
            if ($part==='' || $part==='.') continue;
            if ($part==='..') { array_pop($parts); continue; }
            $parts[]=$part;
        }
        return '/'.implode('/',$parts);
    }

    public static function table(string $name): string
    {
        if (!isset(self::TABLES[$name])) throw new InvalidArgumentException('Неизвестный каталог.');
        return self::TABLES[$name];
    }
    private function versionPath(): string { return $this->directory.'/catalog-'.$this->namespace.'.version'; }
    private function valuePath(string $name, string $version): string { return $this->directory.'/catalog-'.$this->namespace.'-v2-'.$name.'-'.$version.'.json'; }
    private function apcuKey(string $name, string $version): string { return 'mobfarm.catalog.'.$this->namespace.'.v2.'.$name.'.'.$version; }

    /** @return resource */
    private function lockVersion()
    {
        $path=$this->versionPath();
        if (is_link($path)) throw new RuntimeException('Недопустимая ссылка файла версии кэша.');
        if (!is_writable($this->directory)) throw new RuntimeException('Каталог кэша недоступен для записи.');
        $file=fopen($path,'c+b');
        if ($file===false || !flock($file, LOCK_EX)) { if (is_resource($file)) fclose($file); throw new RuntimeException('Не удалось заблокировать версию каталога.'); }
        if (!chmod($path,0600)) { flock($file,LOCK_UN); fclose($file); throw new RuntimeException('Не удалось защитить файл версии каталога.'); }
        return $file;
    }
    /** @param resource $file */
    private function readLocked($file): string
    {
        rewind($file); $version=stream_get_contents($file);
        if ($version===false) throw new RuntimeException('Не удалось прочитать версию каталога.');
        if ($version==='') { $version=bin2hex(random_bytes(16)); $this->writeLocked($file,$version); }
        return $version;
    }
    /** @param resource $file */
    private function writeLocked($file, string $version): void
    {
        rewind($file);
        if (!ftruncate($file,0) || fwrite($file,$version)!==strlen($version) || !fflush($file) || (function_exists('fsync') && !fsync($file))) throw new RuntimeException('Не удалось записать версию каталога.');
    }
    private function version(): ?string
    {
        try { $file=$this->lockVersion(); }
        catch (RuntimeException|ErrorException $e) { $this->request=[]; return null; }
        try { $v=$this->readLocked($file); }
        catch (RuntimeException|ErrorException $e) { $this->request=[]; return null; }
        finally { flock($file,LOCK_UN); fclose($file); }
        return preg_match('/^[0-9a-f]{32}$/D',$v) ? $v : null;
    }
    /** @return array<int|string,array<string,mixed>> */
    private function loadRows(string $name): array
    {
        $table=self::table($name);
        $fields=$name==='smiles' ? '`id`, `name`, `img`' : '*';
        $result=db_run("SELECT $fields FROM `$table` ORDER BY `id`");
        if (!$result instanceof mysqli_result) throw new RuntimeException('Не удалось прочитать справочник.');
        $rows=[];
        while ($row=$result->fetch_assoc()) {
            $id=(string)($row['id'] ?? '');
            if ($id==='' || !ctype_digit($id)) { $result->free(); throw new RuntimeException('Некорректный ключ справочника.'); }
            $rows[$id]=$row;
        }
        $result->free(); return $rows;
    }
    /** @phpstan-assert-if-true array{expires:int,rows:array<int|string,array<string,mixed>>} $data */
    private static function validValue(mixed $data): bool
    {
        if (!is_array($data) || !isset($data['expires'],$data['rows']) || !is_int($data['expires']) || $data['expires']<=time() || !is_array($data['rows'])) return false;
        foreach ($data['rows'] as $id => $row) {
            if (!ctype_digit((string)$id) || !is_array($row) || !isset($row['id']) || (string)$row['id']!==(string)$id) return false;
            foreach ($row as $column => $value) if (!is_string($column) || (!is_scalar($value) && $value!==null)) return false;
        }
        return true;
    }
    /** @return array{expires:int,rows:array<int|string,array<string,mixed>>}|null */
    private function readValue(string $name, string $version): ?array
    {
        if ($this->apcu) {
            $data=apcu_fetch($this->apcuKey($name,$version),$found);
            return $found && self::validValue($data) ? $data : null;
        }
        $path=$this->valuePath($name,$version);
        if (is_link($path) || !is_file($path) || !is_readable($path)) return null;
        try {
            $size=filesize($path);
            if ($size===false || $size>16*1024*1024) return null;
            $json=file_get_contents($path);
        } catch (ErrorException $e) { return null; }
        if ($json===false) return null;
        try { $data=json_decode($json,true,512,JSON_THROW_ON_ERROR); } catch (JsonException $e) { return null; }
        return self::validValue($data) ? $data : null;
    }
    private function pruneExpiredFiles(): void
    {
        $prefix='catalog-'.$this->namespace.'-';
        foreach (glob($this->directory.'/'.$prefix.'*.json') ?: [] as $path) {
            $name=basename($path);
            if (!preg_match('/^'.preg_quote($prefix,'/').'(?:v2-)?(?:plant|pet|tree|level|soil|plant2|fish|smiles|gift)-[0-9a-f]{32}\.json$/D',$name)) continue;
            if (!is_link($path) && is_file($path) && ($mtime=filemtime($path))!==false && $mtime<time()-600 && !unlink($path)) {
                throw new RuntimeException('Не удалось удалить устаревший файл кэша.');
            }
        }
    }
    /** @param array{expires:int,rows:array<int|string,array<string,mixed>>} $data */
    private function publish(string $name, string $version, array $data): void
    {
        if ($this->apcu) { apcu_store($this->apcuKey($name,$version),$data,self::TTL); return; }
        try { $json=json_encode($data,JSON_THROW_ON_ERROR); } catch (JsonException $e) { return; }
        if (!is_writable($this->directory)) return;
        $temp=tempnam($this->directory,'catalog-tmp-'); if ($temp===false) return;
        try {
            if (dirname($temp)!==$this->directory || !chmod($temp,0600)) return;
            if (file_put_contents($temp,$json,LOCK_EX)!==strlen($json)) return;
            if (!rename($temp,$this->valuePath($name,$version))) return;
            $this->pruneExpiredFiles();
        } finally { if (is_file($temp) && !unlink($temp)) throw new RuntimeException('Не удалось удалить временный файл кэша.'); }
    }
    /** @return array<int|string,array<string,mixed>> */
    public function get(string $name): array
    {
        self::table($name);
        if (db_tx_state()['depth']>0) return $this->loadRows($name); // В транзакции читаем собственные изменения и не публикуем их до COMMIT.
        for ($attempt=0;$attempt<3;$attempt++) {
            $version=$this->version();
            if ($version===null) { $this->request=[]; return $this->loadRows($name); }
            if (($this->request[$name]['version'] ?? null)===$version && $this->request[$name]['expires']>time()) return $this->request[$name]['rows'];
            $data=$this->readValue($name,$version);
            $fresh=$data===null;
            if ($fresh) $data=['expires'=>time()+self::TTL,'rows'=>$this->loadRows($name)];
            if ($this->version()!==$version) continue;
            if ($fresh) {
                try { $this->publish($name,$version,$data); }
                catch (RuntimeException|ErrorException $e) { /* Данные из БД остаются пригодны для отображения. */ }
            }
            $this->request[$name]=['version'=>$version,'expires'=>$data['expires'],'rows'=>$data['rows']];
            return $data['rows'];
        }
        $this->request=[]; return $this->loadRows($name);
    }
    /** Вызывать после UPDATE, но внутри db_tx: блокировка удерживается до COMMIT/ROLLBACK. */
    public function invalidateAfterCommit(string $name): void
    {
        self::table($name);
        if (db_tx_state()['depth']===0) throw new LogicException('Инвалидацию нужно зарегистрировать внутри db_tx.');
        if ($this->pending || isset(self::$pendingNamespaces[$this->namespace])) return;
        $file=$this->lockVersion();
        try {
            $previous=$this->readLocked($file);
            $this->writeLocked($file,'!'); // После сбоя читатели обходят кэш.
            $this->pending=true; self::$pendingNamespaces[$this->namespace]=true; $this->request=[];
            $finish=function (bool $committed) use ($file,$previous): void {
                try { $this->writeLocked($file,$committed ? bin2hex(random_bytes(16)) : $previous); }
                finally { $this->pending=false; unset(self::$pendingNamespaces[$this->namespace]); $this->request=[]; flock($file,LOCK_UN); fclose($file); }
            };
            if (!db_tx_on_commit(static function () use ($finish): void { $finish(true); }) || !db_tx_on_rollback(static function () use ($finish): void { $finish(false); })) throw new LogicException('Не удалось зарегистрировать callbacks транзакции.');
        } catch (Throwable $e) {
            $this->pending=false; unset(self::$pendingNamespaces[$this->namespace]); flock($file,LOCK_UN); fclose($file); throw $e;
        }
    }
    /** Только для сброса анонимной фикстуры при остановленных процессах записи. */
    public function invalidateFixture(): void
    {
        if (!defined('TEST_DB_NAME') || constant('TEST_DB_NAME')!=='kolhoz_test' || db_tx_state()['depth']!==0) throw new LogicException('Сброс разрешён только для изолированной фикстуры.');
        $result=$this->db->query('SELECT DATABASE()');
        if (!$result instanceof mysqli_result) throw new RuntimeException('Не удалось определить базу фикстуры.');
        $dbName=$result->fetch_row()[0] ?? null; $result->free();
        if ($dbName!=='kolhoz_test') throw new LogicException('Неверная база фикстуры.');
        $file=$this->lockVersion();
        try { $this->writeLocked($file,'!'); $this->writeLocked($file,bin2hex(random_bytes(16))); $this->request=[]; }
        finally { flock($file,LOCK_UN); fclose($file); }
    }
}

/** Контекст кэша действует только в текущем запросе. */
final class CatalogContext
{
    private static ?CatalogCache $cache = null;
    public static function current(): ?CatalogCache { return self::$cache; }
    public static function configure(CatalogCache $cache): void
    {
        if (self::$cache !== null) throw new LogicException('Каталог уже настроен для этого запроса.');
        self::$cache = $cache;
    }
}

function catalog_configure(mysqli $db, string $installation, string $directory, bool $preferApcu = true): void
{
    if (CatalogContext::current()!==null) throw new LogicException('Каталог уже настроен для этого запроса.');
    CatalogContext::configure(new CatalogCache($db,$installation,$directory,$preferApcu));
}
/** @return array<int|string,array<string,mixed>> */
function catalog(string $name): array
{
    $cache=CatalogContext::current();
    if ($cache===null) throw new LogicException('Каталог не настроен.');
    return $cache->get($name);
}
function catalog_invalidate_after_commit(string $name): void
{
    $cache=CatalogContext::current();
    if ($cache===null) throw new LogicException('Каталог не настроен.');
    $cache->invalidateAfterCommit($name);
}
function catalog_invalidate_fixture(mysqli $db, string $installation, string $directory): void
{
    (new CatalogCache($db,$installation,$directory,false))->invalidateFixture();
}

/** Ленивая настройка из общего контекста приложения. */
function catalog_optional(): ?CatalogCache
{
    $cache=CatalogContext::current();
    if ($cache!==null) return $cache;
    $directory=app_config_get('CATALOG_CACHE_DIR'); $installation=app_config_get('CATALOG_INSTALLATION');
    if (($directory===null || $directory==='') && ($installation===null || $installation==='')) return null;
    if (!is_string($directory) || $directory==='' || !is_string($installation) || $installation==='') throw new LogicException('Неполная конфигурация кэша справочника.');
    global $db;
    if (!isset($db) || !$db instanceof mysqli) throw new LogicException('Нет соединения с БД для каталога.');
    catalog_configure($db,$installation,$directory);
    return CatalogContext::current();
}
/** Только для отображения; игровые действия и цены требуют актуальной БД.
 * @return array<string,mixed>|null
 */
function catalog_plant_display(int $id): ?array
{
    if ($id<=0) return null;
    try {
        $cache=catalog_optional();
        if ($cache!==null) {
            $row=$cache->get('plant')[$id] ?? null;
            return $row===null ? null : ['id'=>$row['id'],'name'=>$row['name']];
        }
    }
    catch (Throwable $e) { /* При сбое кэша читаем БД. */ }
    $row=db_row('SELECT `id`, `name` FROM `kolhoz_plant` WHERE `id` = ?', [$id]);
    if ($row!==null) $row['id']=(string)$row['id'];
    return $row;
}
/** Ошибка настройки или инвалидации включённого кэша откатывает запись. */
function catalog_write(string $name, callable $write): bool
{
    CatalogCache::table($name);
    return db_tx(static function () use ($name,$write): bool {
        if ($write()===false) return false;
        $cache=catalog_optional();
        if ($cache!==null) $cache->invalidateAfterCommit($name);
        return true;
    }) === true;
}

/** @return list<array<string,mixed>> */
function catalog_smiles_display(): array
{
    try { $cache=catalog_optional(); if ($cache!==null) return array_values($cache->get('smiles')); }
    catch (Throwable $e) { /* При сбое кэша читаем БД. */ }
    return db_all('SELECT `id`, `name`, `img` FROM `kolhoz_smiles` ORDER BY `id`');
}

/** Строки для отображения; действия читают актуальную БД внутри транзакции.
 * @return array<int|string,array<string,mixed>>
 */
function catalog_display_rows(string $name): array
{
    if (!in_array($name,['plant','pet','tree','soil','plant2','fish','gift','level'],true)) throw new InvalidArgumentException('Unsupported display catalog.');
    try { $cache=catalog_optional(); if ($cache!==null) return $cache->get($name); }
    catch (Throwable $e) { /* При сбое кэша читаем БД. */ }
    $table=CatalogCache::table($name);
    $result=db_run("SELECT * FROM `$table` ORDER BY `id`");
    if (!$result instanceof mysqli_result) return [];
    $rows=[];
    while ($row=$result->fetch_assoc()) $rows[$row['id']]=$row;
    $result->free();
    return $rows;
}

/**
 * Готовит замены для уже экранированного текста. При одинаковых псевдонимах
 * используется первая запись справочника (каталог упорядочен по id).
 * @return array<string,string>
 */
function catalog_smile_replacements(): array
{
    static $previous = null;
    static $map = [];
    $rows = catalog_smiles_display();
    if ($rows === $previous) return $map;
    $previous = $rows;
    $map = [];
    foreach ($rows as $row) {
        $image = "<img src='".hsc(catalog_smile_image($row['img']))."' alt='o'/>";
        foreach (explode(',', (string)$row['name']) as $code) {
            if ($code !== '') $map[hsc($code)] ??= $image;
        }
    }
    // Сохраняем смайлы в старых сообщениях после исправления справочника.
    // Явно заданные администратором коды имеют приоритет.
    foreach ([
        '.алергия.' => '.аллергия.', '.ципа.' => '.цыпа.', '.молодожоны.' => '.молодожёны.',
        '.морожено.' => '.мороженое.', '.ненадо.' => '.не надо.',
    ] as $old => $new) {
        if (isset($map[$new])) $map[$old] ??= $map[$new];
    }
    return $map;
}
