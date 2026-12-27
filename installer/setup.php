<?php
declare(strict_types=1);

// Код мастера поставляется только в отдельном архиве с мастером.
final class SetupProblem extends RuntimeException {}

function setup_require(bool $condition, string $message): void
{
    if (!$condition) throw new SetupProblem($message);
}

function setup_finished(): bool
{
    $config = dirname(__DIR__).'/inc/config.local.php';
    return file_exists($config) || is_link($config) || file_exists(__DIR__.'/installed');
}

function setup_preflight(): array
{
    $root = dirname(__DIR__);
    $issues = [];
    if (realpath($_SERVER['DOCUMENT_ROOT'] ?? '') !== $root.'/public') {
        $issues[] = 'Выберите папку public корнем сайта в настройках домена.';
    }
    if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80600) $issues[] = 'Выберите PHP 8.3, 8.4 или 8.5.';
    foreach (['mysqli', 'mysqlnd', 'mbstring', 'gd'] as $module) {
        if (!extension_loaded($module)) $issues[] = "Включите расширение $module.";
    }
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng')) {
        $issues[] = 'Включите поддержку JPEG и PNG в GD.';
    }
    if (session_status() !== PHP_SESSION_ACTIVE) $issues[] = 'Проверьте, может ли PHP сохранять сессии.';
    if (!function_exists('link')) $issues[] = 'Для сохранения настроек нужна функция link. Уточните у поддержки хостинга.';
    if (!function_exists('putenv')) $issues[] = 'Для обновления таблиц нужна функция putenv. Обратитесь в поддержку хостинга.';
    if (ini_get('session.save_handler') !== 'files') $issues[] = 'Выберите хранение сессий PHP в файлах.';
    foreach (['inc', 'installer', 'session.txt', 'images/avatars', 'images/photos', 'images/ava_pet', 'images/PetPhoto', 'images/kollxoz', 'images/icons'] as $path) {
        if (!is_writable("$root/$path")) $issues[] = "Дайте PHP право записи в $path.";
    }
    foreach (['images', 'img', 'zver'] as $dir) {
        if (!is_dir("$root/public/$dir") || realpath("$root/public/$dir") !== realpath("$root/$dir")) {
            $issues[] = "Проверьте ссылку public/$dir на папку $dir.";
        }
    }
    foreach (['public/.htaccess', 'images/.htaccess', 'installer/base.sql', 'installer/files.json'] as $path) {
        if (!is_file("$root/$path")) $issues[] = "Восстановите $path из архива установки.";
    }
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'BASE_URL'] as $name) {
        if (getenv($name) !== false && getenv($name) !== '') $issues[] = "Настройки сервера уже задают $name. Используйте отдельный сайт.";
    }
    return $issues;
}

function setup_field(string $key, int $limit, bool $trim = true): string
{
    $value = $_POST[$key] ?? null;
    setup_require(is_string($value) && !str_contains($value, "\0"), 'Проверьте поля формы.');
    if ($trim) $value = trim($value);
    setup_require($value !== '' && mb_check_encoding($value, 'UTF-8') && mb_strlen($value) <= $limit, 'Заполните все поля и проверьте длину значений.');
    return $value;
}

function setup_settings(): array
{
    $host = setup_field('host', 255);
    setup_require((bool)preg_match('/\A[a-zA-Z0-9._-]+(?::[0-9]{1,5})?\z/', $host), 'Укажите адрес MySQL без протокола, при необходимости с портом.');
    $url = rtrim(setup_field('url', 512), '/');
    $parts = parse_url($url);
    setup_require(is_array($parts) && ($parts['scheme'] ?? '') === 'https' && filter_var($url, FILTER_VALIDATE_URL) !== false
        && !isset($parts['user']) && !isset($parts['query']) && !isset($parts['fragment'])
        && !preg_match('/[<>\x22\x27\\\\]/', $url), 'Укажите полный адрес игры с https:// без параметров.');
    return ['DB_HOST'=>$host, 'DB_NAME'=>setup_field('database', 64), 'DB_USER'=>setup_field('username', 64),
        'DB_PASSWORD'=>setup_field('secret', 512, false), 'BASE_URL'=>$url];
}

function setup_admin(): array
{
    $nick = setup_field('nick', 16);
    $email = setup_field('email', 50);
    $password = setup_field('password', 32, false);
    setup_require((bool)preg_match('/\A(?:[a-zA-Z0-9_-]{4,16}|[а-яА-ЯёЁ0-9_-]{4,16})\z/u', $nick),
        'Ник должен содержать от 4 до 16 символов. Используйте один алфавит, цифры, дефис или подчёркивание.');
    setup_require(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 'Проверьте адрес электронной почты.');
    setup_require(mb_strlen($password) >= 12 && trim($password) === $password && $password === setup_field('repeat', 32, false),
        'Введите одинаковый пароль дважды, от 12 до 32 символов без пробелов по краям.');
    return [$nick, $email, $password];
}

/** Список и содержимое миграций зафиксированы при сборке пакета. */
function setup_files(): array
{
    $files = json_decode(file_get_contents(__DIR__.'/files.json'), true, 512, JSON_THROW_ON_ERROR);
    $migrations = [];
    foreach ($files as $name => $hash) {
        setup_require((bool)preg_match('~\A(base\.sql|migrations/(?:[0-9]{4}_\w+\.(?:php|sql)|support/\w+\.php))\z~', $name)
            && hash_file('sha256', __DIR__.'/'.$name) === $hash, 'Файлы установки повреждены. Повторно распакуйте тот же архив.');
        if (dirname($name) === 'migrations') $migrations[basename($name)] = __DIR__.'/'.$name;
    }
    ksort($migrations, SORT_STRING);
    setup_require(isset($files['base.sql']) && array_key_first($migrations) === '0001_schema_migrations.sql', 'Проверьте комплект установки.');
    return $migrations;
}

function setup_sql(mysqli $db, string $file): void
{
    $db->multi_query(file_get_contents($file));
    do {
        $result = $db->store_result();
        if ($result instanceof mysqli_result) $result->free();
    } while ($db->more_results() && $db->next_result());
    if ($db->errno !== 0) throw new RuntimeException();
}

// Не принимаем готовую игру, даже если в ней уже есть таблица версий.
// Продолжать разрешается только на БД с парной случайной меткой этой установки.
function setup_start(mysqli $db, array $files): string
{
    $state = __DIR__.'/state.json';
    $empty = $db->query('SHOW FULL TABLES')->num_rows === 0;
    if (!$empty) {
        $refusal = 'База не пуста. Укажите новую пустую базу. Для действующей игры используйте инструкцию обновления.';
        setup_require(is_file($state), $refusal);
        $marker = json_decode(file_get_contents($state), true, 512, JSON_THROW_ON_ERROR);
        setup_require(is_string($marker) && (bool)preg_match('/^setup-[a-f0-9]{64}$/D', $marker), $refusal);
        setup_require($db->query("SHOW TABLES LIKE 'schema_migrations'")->num_rows === 1
            && $db->execute_query('SELECT 1 FROM schema_migrations WHERE version=?', [$marker])->num_rows === 1, $refusal);
        setup_require($db->query('SELECT 1 FROM kolhoz_user LIMIT 1')->num_rows === 0, $refusal);
        return $marker;
    }
    $marker = 'setup-'.bin2hex(random_bytes(32));
    setup_require(file_put_contents($state, json_encode($marker, JSON_THROW_ON_ERROR), LOCK_EX) === strlen($marker)+2,
        'Проверьте право записи в installer.');
    setup_sql($db, __DIR__.'/base.sql');
    $first = array_key_first($files);
    setup_sql($db, $files[$first]);
    $db->execute_query('INSERT INTO schema_migrations (version) VALUES (?), (?)', [$first, $marker]);
    return $marker;
}

function setup_migrate(mysqli $db, array $files, string $marker, string $map = '{}'): int
{
    $applied = array_column($db->query('SELECT version FROM schema_migrations ORDER BY version')->fetch_all(), 0);
    $applied = array_values(array_diff($applied, [$marker]));
    $done = count($applied);
    setup_require($applied === array_slice(array_keys($files), 0, $done), 'Нарушена последовательность миграций. Проверьте версию архива.');
    // Для переноса сюда допускается только проверенная копия после подтверждений владельца.
    foreach (['MIGRATION_CHARSET_BACKUP_VERIFIED=1', 'MIGRATION_CHARSET_ENCODING_MAP='.$map,
        'MIGRATION_LOG='.__DIR__.'/migration.log',
        'MIGRATION_FORUM_WRITES_STOPPED=1', 'MIGRATION_NUMERIC_WRITES_STOPPED=1',
        'MIGRATION_NUMERIC_BACKUP_VERIFIED=1'] as $setting) {
        setup_require(putenv($setting), 'Хостинг не разрешил подготовить окружение миграций.');
    }
    // Короткие запросы позволяют продолжить работу на хостингах с лимитом времени PHP.
    foreach (array_slice($files, $done, 5, true) as $version => $file) {
        $mode = strcmp($version, '0038_') < 0 ? '' : 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO';
        $db->execute_query('SET SESSION sql_mode=?', [$mode]);
        try {
            if (str_ends_with($version, '.sql')) {
                setup_sql($db, $file);
            } else {
                $migrate = require $file;
                // 0004 ожидает errno 1118, чтобы повторить ALTER с узкой кодировкой.
                if (str_starts_with($version, '0004_')) mysqli_report(MYSQLI_REPORT_OFF);
                try {
                    $migrate($db);
                } finally {
                    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                }
            }
            $db->execute_query('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
            ++$done;
        } catch (Throwable $error) {
            if (str_starts_with($version, '0008_') && preg_match('/standard или binary для (\w+\.\w+)/u', $error->getMessage(), $match)) {
                throw new SetupProblem('Уточните кодировку '.$match[1].' в карте кодировок. Без проверки не выбирайте способ преобразования.');
            }
            throw new SetupProblem('Не завершено обновление '.substr($version, 0, 4).'. Проверьте структуру, данные и права MySQL. При прерывании изменения кодировки восстановите копию в новой базе.');
        }
    }
    return $done;
}

function setup_finish(mysqli $db, string $marker, array $settings, ?array $admin): void
{
    $config = dirname(__DIR__).'/inc/config.local.php';
    $pending = dirname($config).'/.install-'.bin2hex(random_bytes(12)).'.php';
    $content = "<?php\n\$app_config = ".var_export($settings, true).";\n";
    $old = umask(0077);
    try {
        setup_require(file_put_contents($pending, $content, LOCK_EX) === strlen($content), 'Не удалось сохранить настройки. Проверьте место и права записи в inc.');
        $db->begin_transaction();
        if ($admin !== null) {
            [$nick, $email, $password] = $admin;
            // Стартовые ресурсы совпадают с обычной регистрацией. Права выдаются только первому владельцу.
            $db->execute_query('INSERT INTO kolhoz_user (id,nick,password,email,pol,money,rubies,status,dostup,id_prig) VALUES (1,?,?,?,?,?,?,?,?,?)',
                [$nick, auth_hash($password), $email, '1', '500000', '5000', '3', '1', 0]);
        }
        $db->execute_query('DELETE FROM schema_migrations WHERE version=?', [$marker]);
        setup_require($db->affected_rows === 1 && !setup_finished(), 'Установка уже завершена или запущена в другом окне.');
        // Жёсткая ссылка публикует полностью записанный файл без замены чужого конфига.
        setup_require(link($pending, $config), 'Не удалось опубликовать настройки в inc. Проверьте право создания ссылок.');
        try {
            $db->commit();
        } catch (Throwable $error) {
            unlink($config);
            throw $error;
        }
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    } finally {
        if (is_file($pending)) unlink($pending);
        umask($old);
    }
    rename(__DIR__.'/state.json', __DIR__.'/installed');
    unlink(__DIR__.'/key.txt');
}

function setup_step(bool $upgrade): array
{
    setup_require(csrf_valid($_POST['t'] ?? null), 'Сессия истекла. Обновите страницу и заново подтвердите доступ.');
    $key = __DIR__.'/key.txt';
    setup_require(isset($_SESSION['ownership']) && is_file($key) && !is_link($key) && filesize($key) <= 128
        && hash_equals($_SESSION['ownership'], trim((string)file_get_contents($key))),
        'Сохраните код из первого шага в installer/key.txt и повторите попытку в этой вкладке.');
    $settings = setup_settings();
    $admin = $upgrade ? null : setup_admin();
    $options = $upgrade ? upgrade_options($settings) : null;
    $files = setup_files();
    $lock = fopen(__DIR__.'/setup.php', 'r');
    setup_require($lock && flock($lock, LOCK_EX | LOCK_NB), 'Другой запрос установки ещё выполняется. Дождитесь его завершения.');
    clearstatcache();
    setup_require(!setup_finished(), 'Игра уже установлена.');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $db = new mysqli($settings['DB_HOST'], $settings['DB_USER'], $settings['DB_PASSWORD'], $settings['DB_NAME']);
        $db->set_charset('utf8mb4');
    } catch (Throwable) {
        throw new SetupProblem('Нет подключения к MySQL. Сверьте адрес, имя базы, пользователя, пароль и его права в панели.');
    }
    try {
        setup_require(str_starts_with($db->server_info, '8.') && !str_contains($db->server_info, 'MariaDB'), 'Для игры нужен сервер MySQL 8.');
        setup_require((int)$db->query("SELECT GET_LOCK(CONCAT('mf:',LEFT(SHA2(DATABASE(),256),50)),0)")->fetch_row()[0] === 1,
            'База занята другой установкой. Повторите попытку позже.');
        if ($options !== null) return upgrade_step($db, $files, $settings, $options);
        $marker = setup_start($db, $files);
        $done = setup_migrate($db, $files, $marker);
        if ($done === count($files)) setup_finish($db, $marker, $settings, $admin);
        return ['done'=>$done, 'total'=>count($files)];
    } finally {
        $db->close();
        fclose($lock);
    }
}
