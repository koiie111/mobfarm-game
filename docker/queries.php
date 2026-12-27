<?php
// make queries P=<маршрут> U=<ник>: число SQL-запросов страницы и топ-20 шаблонов (F-07).
// Работает на kolhoz_test через web-test; БД перед замером перезаливается.

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../tests/bootstrap.php';

$route = $argv[1] ?? 'myfarm';
$nick = $argv[2] ?? 't_mid';
$route = ltrim($route, '?');

HttpTestCase::resetDb();
$jar = tempnam(sys_get_temp_dir(), 'mf_q_');
register_shutdown_function(static function () use ($jar): void {
    if (is_file($jar)) unlink($jar);
});
$get = function (string $path, ?array $post = null) use ($jar): array {
    $ch = curl_init(TEST_BASE . '/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    return [$code, (string)$body];
};

[$authCode, $authBody] = $get('?auth');
if ($authCode !== 200 || !preg_match('/name="t" value="([0-9a-f]{64})"/', $authBody, $token)) {
    fwrite(STDERR, "Не удалось получить CSRF для входа; замер отменён.\n");
    exit(1);
}
[$authCode, $authBody] = $get('?ok', ['nick' => $nick, 'password' => 'test', 't' => $token[1]]);
if ($authCode !== 200 || str_contains($authBody, 'name="password"')) {
    fwrite(STDERR, "Вход тестового игрока не выполнен; гостевой замер не допускается.\n");
    exit(1);
}
$code = 0;
$queries = (new QueryCounter())->capture(function () use ($get, $route, &$code) {
    [$code] = $get('?' . $route);
});
unlink($jar);

$top = QueryCounter::top($queries);
printf("%s ?%s: HTTP %d, SQL-запросов: %d (уникальных шаблонов: %d)\n", $nick, $route, $code, count($queries), count($top));
$i = 0;
foreach ($top as $tpl => $n) {
    if (++$i > 20) {
        break;
    }
    printf("%4d × %s\n", $n, mb_strimwidth($tpl, 0, 150, '…'));
}
