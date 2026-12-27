<?php
// Одноразовый прогон только в отдельном compose-проекте на анонимной БД.
if (PHP_SAPI !== 'cli' || getenv('DB_NAME') !== 'kolhoz_test' || getenv('DB_HOST') !== 'db'
    || getenv('PERF_FIXTURE') !== 'reset' || getenv('TEST_BASE_URL')) {
    if (PHP_SAPI === 'cli') fwrite(STDERR, "Нужен изолированный web-test, DB_NAME=kolhoz_test, DB_HOST=db и PERF_FIXTURE=reset.\n");
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../tests/bootstrap.php';

if ($argc > 2 || !in_array($argv[1] ?? 'load', ['load', 'views'], true)) {
    fwrite(STDERR, "Использование: php docker/performance.php [load|views]\n");
    exit(1);
}
HttpTestCase::resetDb();
$db = HttpTestCase::db();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function perf_login(string $nick): CurlHandle
{
    $ch = curl_init(TEST_BASE.'/?auth');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 30]);
    if (!preg_match('/name="t" value="([a-f0-9]{64})"/', (string)curl_exec($ch), $token)) throw new RuntimeException('Нет формы входа');
    curl_setopt_array($ch, [
        CURLOPT_URL => TEST_BASE.'/?ok',
        CURLOPT_POSTFIELDS => http_build_query(['nick' => $nick, 'password' => 'test', 't' => $token[1]]),
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $body = curl_exec($ch);
    if (!$body || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200 || str_contains($body,'name="password"')) throw new RuntimeException("Ошибка входа $nick");
    curl_setopt_array($ch, [CURLOPT_HTTPGET => true, CURLOPT_FOLLOWLOCATION => false]);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Timed-Request: 1']);
    return $ch;
}

// Без конкуренции измеряем страницы из SQL-бюджетов. Авторизация вне замера.
if (($argv[1] ?? '') === 'views') {
    $budgets = json_decode(file_get_contents(__DIR__.'/../tests/budgets.json'), true, 512, JSON_THROW_ON_ERROR);
    $sessions = $times = $byRoute = [];
    for ($i = 0; $i < 20; ++$i) {
        foreach (array_keys($budgets['budgets']) as $key) {
            [$nick, $route] = explode(':', $key);
            $ch = $sessions[$nick] ??= perf_login($nick);
            curl_setopt($ch, CURLOPT_URL, TEST_BASE.'/?'.$route);
            $body = curl_exec($ch);
            if (!$body || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200 || str_contains($body, 'name="password"')) {
                throw new RuntimeException("Ошибка просмотра $key");
            }
            $times[] = $byRoute[$route][] = curl_getinfo($ch, CURLINFO_TOTAL_TIME_T) / 1000;
        }
    }
    echo json_encode(['requests' => count($times), 'ms' => perf_percentiles($times),
        'routes' => array_map('perf_percentiles', $byRoute)], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(0);
}

$fields = array_column($db->query('SHOW COLUMNS FROM kolhoz_user')->fetch_all(MYSQLI_ASSOC), 'Field');
$columns = implode(',', array_map(static fn($field) => "`$field`", array_diff($fields, ['id', 'nick'])));
$size = (int)(getenv('PERF_SESSIONS') ?: 50);
$ramp = (int)getenv('PERF_RAMP_MS');
if ($size < 1 || $size > 500 || $ramp < 0 || $ramp > 60000) throw new InvalidArgumentException('Допустимы 1–500 игроков и 0–60000 мс.');
$players = [];
for ($i = 1; $i <= $size; ++$i) {
    $id = 1000 + $i;
    $db->execute_query("INSERT INTO kolhoz_user (id,nick,$columns) SELECT ?,?,$columns FROM kolhoz_user WHERE nick='t_novice'", [$id, "bench$i"]);
    $db->execute_query('UPDATE kolhoz_user SET level=30, irregate=1, conveyor=1, gardener=0, trofim=0, workman=0 WHERE id=?', [$id]);
    $db->execute_query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_water,time_soil) VALUES (?,5,'1','1',?,0,?)", [$id, time()+7200, time()+7200]);
    $db->execute_query('INSERT INTO kolhoz_petground (id_user,id_pet,level,time,time_money2,last_rf) VALUES (?,1,1,?,14400,?)', [$id, time()+7200, time()]);
    $players[] = perf_login("bench$i");
}

function perf_status(mysqli $db): array
{
    $result = $db->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_running','Innodb_row_lock_waits','Innodb_row_lock_time')");
    return array_column($result->fetch_all(MYSQLI_ASSOC), 'Value', 'Variable_name');
}

$before = perf_status($db);
$peak = $samples = $errors = 0;
$multi = curl_multi_init();
$paths = ['?myfarm', 'myfarm&water_all', '?mypetfarm', 'mypetfarm&money_all', '?chat'];
$steps = $times = $byStep = [];
$start = $nextSample = hrtime(true);
$left = $size;
$launched = 0;
$connect = $firstByte = $operations = [];
while ($left) {
    while ($launched < $size && hrtime(true)-$start >= $launched*$ramp*1000000/max(1,$size-1)) {
        $ch = $players[$launched++];
        $steps[spl_object_id($ch)] = 0;
        curl_setopt($ch, CURLOPT_URL, TEST_BASE.'/'.$paths[0]);
        curl_multi_add_handle($multi, $ch);
    }
    if ($left === $size-$launched) { usleep(1000); continue; }
    if (curl_multi_exec($multi, $running) !== CURLM_OK) throw new RuntimeException('Сбой curl_multi');
    if (hrtime(true) >= $nextSample) {
        $peak = max($peak, (int)perf_status($db)['Threads_running']);
        ++$samples;
        $nextSample = hrtime(true) + 10_000_000;
    }
    while ($info = curl_multi_info_read($multi)) {
        $ch = $info['handle'];
        $step = $steps[spl_object_id($ch)]++;
        $connect[] = curl_getinfo($ch, CURLINFO_CONNECT_TIME_T)/1000;
        $firstByte[] = curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME_T)/1000;
        $times[] = $byStep[$step][] = curl_getinfo($ch, CURLINFO_TOTAL_TIME_T)/1000;
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $body = (string)curl_multi_getcontent($ch);
        curl_multi_remove_handle($multi, $ch);
        $path = $paths[$step+1] ?? null;
        $isAction = $paths[$step][0] !== '?';
        $ok = $info['result'] === CURLE_OK && ($isAction
            ? in_array($code, [302, 303], true)
            : $code === 200 && $body !== '' && !str_contains($body, 'name="password"'));
        // Берём одноразовый токен действия из HTML именно этого игрока.
        if ($ok && $path && $path[0] !== '?') {
            $ok = (bool)preg_match('~href=[\'"](\?'.preg_quote($path, '~').'&t=[a-f0-9]{64}(?:&once=[a-f0-9]{64})?)[\'"]~', html_entity_decode($body), $link);
            $path = $link[1] ?? null;
        }
        if (!$ok) {
            if (++$errors <= 3) fwrite(STDERR, "Ошибка шага $step, HTTP $code\n");
        }
        if (!$ok || !$path) { --$left; continue; }
        curl_setopt($ch, CURLOPT_URL, TEST_BASE.'/'.$path);
        curl_multi_add_handle($multi, $ch);
    }
    if ($left && $running) curl_multi_select($multi, 0.01);
}
$elapsed = (hrtime(true)-$start)/1e9;
$after = perf_status($db);
foreach (['kolhoz_ground' => 'time_water>0', 'kolhoz_petground' => 'time_money2<14400'] as $table => $check) {
    $done = $db->query("SELECT COUNT(DISTINCT id_user) FROM $table WHERE id_user BETWEEN 1001 AND ".(1000+$size)." AND $check")->fetch_row()[0];
    $operations[$table] = (int)$done;
    if ((int)$done !== $size) { ++$errors; fwrite(STDERR, "$table: $done из $size\n"); }
}

function perf_percentiles(array $values): array
{
    sort($values);
    return array_map(static fn($p) => round($values[(int)ceil(count($values) * $p / 100) - 1], 2), [50, 95, 99]);
}

echo json_encode([
    'requests' => count($times),
    'sessions' => $size, 'ramp_ms' => $ramp, 'operations' => $operations,
    'connect_ms' => perf_percentiles($connect), 'ttfb_ms' => perf_percentiles($firstByte),
    'rps' => round(count($times) / $elapsed, 1),
    'ms' => perf_percentiles($times),
    'steps' => array_map('perf_percentiles', $byStep),
    'errors' => $errors,
    'threads_peak' => $peak,
    'samples' => $samples,
    'waits' => $after['Innodb_row_lock_waits'] - $before['Innodb_row_lock_waits'],
    'lock_ms' => $after['Innodb_row_lock_time'] - $before['Innodb_row_lock_time'],
], JSON_THROW_ON_ERROR).PHP_EOL;
exit($errors ? 1 : 0);
