<?php
// Базовый класс HTTP-тестов: игрок ходит по сайту через cookie-jar,
// состояние БД проверяется напрямую (mysqli к kolhoz_test).

use PHPUnit\Framework\TestCase;

abstract class HttpTestCase extends TestCase
{
    // Возвращает только фактические href, декодированные так, как их видит браузер.
    protected function decodedLinks(string $html): string
    {
        preg_match_all('~\bhref\s*=\s*(["\'])(.*?)\1~is', $html, $matches);
        return implode("\n", array_map(
            static fn(string $href): string => 'href="' . html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"',
            $matches[2]
        ));
    }

    protected function renderedActionToken(string $page): string
    {
        $body = $this->get($page)['body'];
        self::assertSame(1, preg_match('~name=["\']once["\'] value=["\']([a-f0-9]{64})["\']~', $body, $matches));
        return $matches[1];
    }

    protected function confirmedCouncilAction(string $page): string
    {
        $html = $this->decodedLinks($this->get($page)['body']);
        $pattern = '~href="(' . preg_quote($page, '~') . '&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~';
        self::assertSame(1, preg_match($pattern, $html, $matches));
        return $matches[1];
    }

    private static ?mysqli $db = null;
    private static ?array $fixtureSchemas = null;
    private static string $fixtureData = '';
    private static ?string $fixtureVersion = null;
    private ?string $jar = null;
    /** @var array{code:int,headers:string,body:string,url:string}|null */
    protected ?array $last = null;
    /** Токен CSRF сессии этого теста: берётся из скрытого поля последней страницы. */
    private ?string $csrf = null;

    /** Перед каждым тест-классом восстанавливаем схему и данные анонимной фикстуры. */
    public static function setUpBeforeClass(): void
    {
        self::resetDb();
    }

    protected function tearDown(): void
    {
        if ($this->jar !== null && is_file($this->jar)) {
            unlink($this->jar);
        }
        $this->jar = null;
    }

    public static function db(): mysqli
    {
        if (self::$db === null) {
            mysqli_report(MYSQLI_REPORT_OFF);
            $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
            if ($db->connect_errno) {
                throw new RuntimeException('Нет подключения к ' . TEST_DB_NAME . ': ' . $db->connect_error);
            }
            $db->set_charset('utf8mb4');
            self::$db = $db;
        }
        return self::$db;
    }

    /** Полная перезаливка kolhoz_test из tests/fixtures/seed.sql. */
    public static function resetDb(): void
    {
        $db = self::db();
        $version = self::fixtureVersion();
        if (self::$fixtureVersion !== $version) {
            self::$fixtureSchemas = null;
        }
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        if (self::$fixtureSchemas !== null) {
            self::restoreFixture($db);
            self::invalidateCatalogFixture($db);
            return;
        }
        $res = $db->query("SELECT table_name FROM information_schema.tables WHERE table_schema = '" . TEST_DB_NAME . "'");
        while ($row = $res->fetch_row()) {
            $db->query('DROP TABLE `' . $row[0] . '`');
        }
        $res->free();
        self::importFixture($db, file_get_contents(TEST_SEED));
        self::migrateDb();
        self::exportFixture($db);
        self::$fixtureVersion = $version;
        self::invalidateCatalogFixture($db);
        // seed.sql использует исторический режим только для импорта.
        $db->query('SET SESSION sql_mode=DEFAULT');
    }

    /** Сброс фикстуры инвалидирует то же пространство кэша, что использует web-test. */
    protected static function invalidateCatalogFixture(mysqli $db): void
    {
        $directory=getenv('CATALOG_CACHE_DIR'); $installation=getenv('CATALOG_INSTALLATION');
        if (($directory===false || $directory==='') && ($installation===false || $installation==='')) return;
        if (!is_string($directory) || $directory==='' || !is_string($installation) || $installation==='') throw new RuntimeException('Incomplete test catalog cache configuration.');
        require_once __DIR__.'/../../inc/db.php';
        require_once __DIR__.'/../../inc/lib/catalog.php';
        $hadDb=array_key_exists('db',$GLOBALS); $previous=$GLOBALS['db'] ?? null;
        $GLOBALS['db']=$db;
        try { catalog_invalidate_fixture($db,$installation,$directory); }
        finally { if ($hadDb) $GLOBALS['db']=$previous; else unset($GLOBALS['db']); }
    }

    private static function importFixture(mysqli $db, string $sql): void
    {
        if (!$db->multi_query($sql)) {
            throw new RuntimeException('seed.sql: ' . $db->error);
        }
        do {
            if ($r = $db->store_result()) {
                $r->free();
            }
        } while ($db->more_results() && $db->next_result());
        if ($db->errno) {
            throw new RuntimeException('seed.sql: ' . $db->error);
        }
    }

    /** Кэш живёт только в памяти PHPUnit и зависит от seed и всех файлов миграций. */
    private static function fixtureVersion(): string
    {
        $files = [TEST_SEED];
        $directory = new RecursiveDirectoryIterator(__DIR__ . '/../../migrations', FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($directory) as $file) {
            if ($file->isFile()) $files[] = $file->getPathname();
        }
        sort($files, SORT_STRING);
        $hash = hash_init('sha256');
        foreach ($files as $file) {
            hash_update($hash, $file);
            hash_update_file($hash, $file);
        }
        return hash_final($hash);
    }

    /** Только что импортированная анонимная фикстура; на диск данные не записываются. */
    private static function exportFixture(mysqli $db): void
    {
        // Текущая seed не содержит триггеров. При их появлении сохраняем полный сброс.
        if ($db->query('SHOW TRIGGERS')->num_rows > 0) return;
        self::$fixtureSchemas = [];
        self::$fixtureData = '';
        $tables = array_column($db->query('SHOW TABLES')->fetch_all(MYSQLI_NUM), 0);
        foreach ($tables as $name) {
            $table = '`' . str_replace('`', '``', $name) . '`';
            $schema = $db->query('SHOW CREATE TABLE ' . $table)->fetch_row();
            self::$fixtureSchemas[$name] = $schema[1];
            self::$fixtureData .= 'DELETE FROM ' . $table . ";\n";
            $columns = $db->query('SHOW COLUMNS FROM ' . $table)->fetch_all(MYSQLI_ASSOC);
            $columns = array_filter($columns, static fn(array $column): bool => !str_contains($column['Extra'], 'VIRTUAL GENERATED') && !str_contains($column['Extra'], 'STORED GENERATED'));
            $names = implode(', ', array_map(static fn(array $column): string => '`' . str_replace('`', '``', $column['Field']) . '`', $columns));
            $rows = $db->query('SELECT ' . $names . ' FROM ' . $table)->fetch_all(MYSQLI_NUM);
            if (!$rows) continue;
            $values = [];
            foreach ($rows as $row) {
                $values[] = '(' . implode(', ', array_map(static fn($value): string => $value === null ? 'NULL' : "'" . $db->real_escape_string((string)$value) . "'", $row)) . ')';
            }
            self::$fixtureData .= 'INSERT INTO ' . $table . ' (' . $names . ') VALUES ' . implode(', ', $values) . ";\n";
        }
    }

    private static function restoreFixture(mysqli $db): void
    {
        $tables = array_fill_keys(array_column($db->query('SHOW TABLES')->fetch_all(MYSQLI_NUM), 0), true);
        $triggers = array_fill_keys(array_column($db->query('SHOW TRIGGERS')->fetch_all(MYSQLI_ASSOC), 'Table'), true);
        foreach (array_diff_key($tables, self::$fixtureSchemas) as $name => $_) {
            $db->query('DROP TABLE `' . str_replace('`', '``', $name) . '`');
        }
        foreach (self::$fixtureSchemas as $name => $schema) {
            $table = '`' . str_replace('`', '``', $name) . '`';
            $current = isset($tables[$name]) ? $db->query('SHOW CREATE TABLE ' . $table)->fetch_row()[1] : null;
            if ($current !== $schema || isset($triggers[$name])) {
                if ($current !== null) $db->query('DROP TABLE ' . $table);
                if (!$db->query($schema)) throw new RuntimeException('Схема фикстуры: ' . $db->error);
            }
        }
        // Неизменённые структуры не пересоздаём: данные InnoDB восстанавливаются одной транзакцией.
        $db->begin_transaction();
        try {
            self::importFixture($db, self::$fixtureData);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /** После перезаливки seed.sql тестовая БД должна быть в той же схеме, что и после make reset-test. */
    private static function migrateDb(): void
    {
        $env = [
            'DB_HOST' => TEST_DB_HOST,
            'DB_USER' => TEST_DB_USER,
            'DB_PASSWORD' => TEST_DB_PASSWORD,
            'DB_NAME' => TEST_DB_NAME,
            'MIGRATION_CHARSET_BACKUP_VERIFIED' => '1', // База только что загружена из анонимной фикстуры.
            'MIGRATION_CHARSET_ENCODING_MAP' => '{}',
            'MIGRATION_NUMERIC_WRITES_STOPPED' => '1',
            'MIGRATION_NUMERIC_BACKUP_VERIFIED' => '1',
            'MIGRATION_FORUM_WRITES_STOPPED' => '1', // Фикстура не обслуживает запросы при переносе.
        ];
        $parts = [];
        foreach ($env as $key => $value) {
            $parts[] = $key . '=' . escapeshellarg($value);
        }
        $cmd = implode(' ', $parts) . ' php docker/migrate.php 2>&1';
        exec($cmd, $out, $code);
        if ($code !== 0) {
            throw new RuntimeException("migrate.php:\n" . implode("\n", $out));
        }
    }

    /** Строка игрока из kolhoz_user по нику. */
    public function user(string $nick): array
    {
        $stmt = self::db()->prepare('SELECT * FROM `kolhoz_user` WHERE `nick` = ?');
        $stmt->bind_param('s', $nick);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $this->assertNotNull($row, "Нет игрока $nick в фикстуре");
        // Контракт тестов — точное значение; тип/scale проверяются через dbValue.
        foreach (['money', 'rubies', 'rating'] as $currency) {
            $row[$currency]=test_amount($row[$currency]);
        }
        return $row;
    }

    /** Подготовка состояния: UPDATE kolhoz_user SET ... WHERE nick = ?. Колонки — только из массива в коде теста. */
    public function setUser(string $nick, array $fields): void
    {
        $set = [];
        $vals = [];
        foreach ($fields as $col => $val) {
            $set[] = '`' . str_replace('`', '', $col) . '` = ?';
            $vals[] = $val;
        }
        $vals[] = $nick;
        $this->dbExec('UPDATE `kolhoz_user` SET ' . implode(', ', $set) . ' WHERE `nick` = ?', $vals);
    }

    /** Одно значение из произвольного запроса (подготовка/проверка в тестах). */
    public function dbValue(string $sql, array $params = []): mixed
    {
        $stmt = self::db()->prepare($sql);
        if ($params) {
            $stmt->bind_param(str_repeat('s', count($params)), ...array_map('strval', $params));
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        return $row[0] ?? null;
    }

    /** Изменяющий запрос для подготовки состояния (UPDATE/DELETE): возвращает число затронутых строк. */
    public function dbExec(string $sql, array $params = []): int
    {
        $db = self::db();
        if ($db->execute_query($sql, $params) === false) {
            throw new RuntimeException('Ошибка подготовки тестовых данных MySQL ' . $db->errno . ': ' . $db->error);
        }
        return $db->affected_rows;
    }

    /** Дополнительные заголовки запросов (например, подмена Host). */
    protected array $extraHeaders = [];

    protected function jar(): string
    {
        if ($this->jar === null) {
            $this->jar = tempnam(sys_get_temp_dir(), 'mf_jar_');
        }
        return $this->jar;
    }

    /** Новая сессия: чистый cookie-jar и токен CSRF (как после сброса cookie). */
    protected function newSession(): void
    {
        if ($this->jar !== null && is_file($this->jar)) {
            unlink($this->jar);
        }
        $this->jar = null;
        $this->csrf = null;
    }

    /** Войти как игрок (POST /?ok), cookie остаются в jar этого теста. */
    public function loginAs(string $nick, string $password = 'test'): array
    {
        $r = $this->post('?ok', ['nick' => $nick, 'password' => $password]);
        return $r;
    }

    public function get(string $path, bool $checkErrors = true): array
    {
        return $this->request('GET', $path, null, $checkErrors);
    }

    /** Одноразовое подтверждение берём из реальной формы темы. */
    protected function forumReplyOnce(int $topic): string
    {
        $page=$this->get('?forum='.$topic, false)['body'];
        preg_match('/<input type="hidden" name="once" value="([a-f0-9]{64})">/', $page, $match);
        self::assertNotEmpty($match, 'Форма ответа должна содержать одноразовое подтверждение');
        return $match[1];
    }

    /** POST с токеном CSRF (подставляется сам, если его нет в $data). */
    public function post(string $path, array $data = [], bool $checkErrors = true): array
    {
        if (!array_key_exists('t', $data)) {
            $data['t'] = $this->csrfToken();
        }
        return $this->request('POST', $path, $data, $checkErrors);
    }

    /** POST ровно с теми данными, что переданы (для проверки отказа без токена). */
    public function postRaw(string $path, array $data = [], bool $checkErrors = true): array
    {
        return $this->request('POST', $path, $data, $checkErrors);
    }

    /** Токен CSRF текущей сессии: если ещё не видели, открываем главную и читаем поле формы. */
    protected function csrfToken(): string
    {
        if ($this->csrf === null) {
            $this->request('GET', '/', null, false);
        }
        return $this->csrf ?? '';
    }

    /**
     * Запрос с автоматическим переходом по redirect.
     * Падает, если в теле есть Fatal/Parse/Uncaught/Warning/Deprecated/Notice или код 5xx.
     */
    protected function request(string $method, string $path, ?array $data, bool $checkErrors): array
    {
        $base = parse_url(TEST_BASE);
        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');
        $url = str_starts_with($path, '/') && $path !== '/' ? $origin.$path : TEST_BASE . '/' . ltrim($path, '/');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_COOKIEJAR => $this->jar(),
            CURLOPT_COOKIEFILE => $this->jar(),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $this->extraHeaders,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data ?? []));
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            $this->fail("$method $url: $err (запущен ли web-test? make test поднимает его сам)");
        }
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $this->last = ['code' => $code, 'headers' => substr($raw, 0, $size), 'body' => substr($raw, $size), 'url' => $final];
        if (preg_match('/<input type="hidden" name="t" value="([0-9a-f]{64})">/', $this->last['body'], $m)) {
            $this->csrf = $m[1];
        } elseif (preg_match('/[?&]t=([0-9a-f]{64})/', $this->last['body'], $m)) {
            $this->csrf = $m[1]; // токен из ссылки-действия (csrf_q())
        }
        if ($checkErrors) {
            $this->assertPageClean($this->last, "$method $path");
        }
        return $this->last;
    }

    protected function assertPageClean(array $r, string $what): void
    {
        $this->assertLessThan(500, $r['code'], "$what: HTTP {$r['code']}");
        $this->assertDoesNotMatchRegularExpression(
            '/(Fatal error|Parse error|Uncaught \w*(Error|Exception)|<b>(Warning|Deprecated|Notice)<\/b>|(Warning|Deprecated|Notice): )/',
            $r['body'],
            "$what: PHP-ошибка в теле страницы"
        );
    }
}
