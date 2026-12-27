<?php
// CLI-применение миграций из migrations/.

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "migrate.php запускается только из CLI\n");
    exit(1);
}

$root = dirname(__DIR__);
$migrationsDir = $root . '/migrations';
$statusOnly = in_array('--status', $argv, true);

$host = getenv('DB_HOST') ?: 'db';
$user = getenv('DB_USER') ?: 'kolhoz';
$password = getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : 'kolhoz';
$database = getenv('DB_NAME') ?: 'kolhoz';

mysqli_report(MYSQLI_REPORT_OFF);
$db = mysqli_connect($host, $user, $password, $database);
if (!$db) {
    fwrite(STDERR, "Не удалось подключиться к БД {$database}: " . mysqli_connect_error() . "\n");
    exit(1);
}

mysqli_set_charset($db, 'utf8mb4');
ensureMigrationsTable($db);

$files = migrationFiles($migrationsDir);
$applied = appliedVersions($db);

if ($statusOnly) {
    $pending = 0;
    foreach ($files as $file) {
        $version = basename($file);
        $state = isset($applied[$version]) ? 'applied' : 'pending';
        if ($state === 'pending') {
            $pending++;
        }
        echo "{$state}\t{$version}\n";
    }
    echo $pending === 0 ? "OK: все миграции применены\n" : "Ожидают применения: {$pending}\n";
    exit($pending === 0 ? 0 : 2);
}

$done = 0;
foreach ($files as $file) {
    $version = basename($file);
    if (isset($applied[$version])) {
        continue;
    }

    // До DB-09 старые типы и пустые строки преобразовывались в режиме legacy.
    $mode = strcmp($version, '0038_') < 0
        ? ''
        : 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO';
    if (!$db->execute_query('SET SESSION sql_mode=?', [$mode])) {
        fwrite(STDERR, "Не удалось настроить режим для миграции {$version}\n");
        exit(1);
    }
    echo "Applying {$version}...\n";
    $ok = str_ends_with($file, '.php')
        ? applyPhpMigration($db, $file)
        : applySqlMigration($db, $file);

    if (!$ok) {
        fwrite(STDERR, "Миграция {$version} остановлена: " . mysqli_error($db) . "\n");
        exit(1);
    }

    $stmt = mysqli_prepare($db, 'INSERT INTO schema_migrations (version) VALUES (?)');
    if (!$stmt) {
        fwrite(STDERR, "Не удалось подготовить запись версии {$version}: " . mysqli_error($db) . "\n");
        exit(1);
    }
    mysqli_stmt_bind_param($stmt, 's', $version);
    if (!mysqli_stmt_execute($stmt)) {
        fwrite(STDERR, "Не удалось записать версию {$version}: " . mysqli_stmt_error($stmt) . "\n");
        exit(1);
    }
    $done++;
}

echo $done === 0 ? "OK: новых миграций нет\n" : "OK: применено миграций: {$done}\n";

function ensureMigrationsTable(mysqli $db): void
{
    $sql = "CREATE TABLE IF NOT EXISTS schema_migrations (
        version varchar(255) NOT NULL,
        applied_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    if (!mysqli_query($db, $sql)) {
        fwrite(STDERR, "Не удалось создать schema_migrations: " . mysqli_error($db) . "\n");
        exit(1);
    }
}

function migrationFiles(string $dir): array
{
    if (!is_dir($dir)) {
        fwrite(STDERR, "Нет каталога миграций: {$dir}\n");
        exit(1);
    }

    $files = glob($dir . '/*.{sql,php}', GLOB_BRACE) ?: [];
    sort($files, SORT_STRING);

    return $files;
}

function appliedVersions(mysqli $db): array
{
    $result = mysqli_query($db, 'SELECT version FROM schema_migrations');
    if (!$result instanceof mysqli_result) {
        fwrite(STDERR, "Не удалось прочитать schema_migrations: " . mysqli_error($db) . "\n");
        exit(1);
    }

    $versions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $versions[$row['version']] = true;
    }

    return $versions;
}

function applySqlMigration(mysqli $db, string $file): bool
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Не удалось прочитать {$file}\n");
        return false;
    }

    if (!mysqli_multi_query($db, $sql)) {
        return false;
    }

    do {
        $result = mysqli_store_result($db);
        if ($result instanceof mysqli_result) {
            mysqli_free_result($result);
        }
        if (mysqli_errno($db) !== 0) {
            return false;
        }
    } while (mysqli_more_results($db) && mysqli_next_result($db));

    return mysqli_errno($db) === 0;
}

function applyPhpMigration(mysqli $db, string $file): bool
{
    $migration = require $file;
    if (is_callable($migration)) {
        $migration($db);
        return true;
    }

    return true;
}
