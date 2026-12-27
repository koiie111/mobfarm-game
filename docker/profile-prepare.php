<?php
// PERF-01: создаёт только временные overlay-файлы для анонимного стенда.
declare(strict_types=1);
if (getenv('DEBUG_PROFILE') !== '1' || getenv('DB_NAME') !== 'kolhoz_test' || $argc !== 2) {
    fwrite(STDERR, "Нужны DEBUG_PROFILE=1, DB_NAME=kolhoz_test и пустой каталог overlay.\n"); exit(1);
}
$target = realpath($argv[1]);
if ($target === false || !is_dir($target) || count(scandir($target)) !== 2) throw new RuntimeException('Нужен пустой каталог overlay.');
$root = dirname(__DIR__);
$files = ['index.php'=>'public/index.php', 'db.php'=>'inc/db.php', 'bootstrap.php'=>'inc/bootstrap.php', 'dispatch.php'=>'inc/dispatch.php'];
$source = [];
foreach ($files as $name => $path) {
    $text = file_get_contents($root.'/'.$path);
    if ($text === false) throw new RuntimeException('Исходный файл не найден: '.$path);
    $source[$name] = $text;
}
$replaceOnce = static function (string $source, string $needle, string $replacement): string {
    if (substr_count($source, $needle) !== 1) throw new RuntimeException('Неожиданная структура профильного участка.');
    return str_replace($needle, $replacement, $source);
};
$source['index.php'] = $replaceOnce($source['index.php'], "<?php\n", "<?php\nrequire_once dirname(__DIR__) . '/docker/profile-runtime.php';\n");
$source['bootstrap.php'] = $replaceOnce($source['bootstrap.php'], "    bootstrap_timezone();\n    session_name('SessionMid');", "    ProfileRuntime::enable();\n    bootstrap_timezone();\n    session_name('SessionMid');");
$source['bootstrap.php'] = $replaceOnce($source['bootstrap.php'], "    require_once __DIR__ . '/start_sess.php';\n    require_once __DIR__ . '/lib/authorization.php';", "    ProfileRuntime::begin('start_sess');\n    require_once __DIR__ . '/start_sess.php';\n    ProfileRuntime::end('start_sess');\n    require_once __DIR__ . '/lib/authorization.php';");
$needle = 'function db_query($sql, array $params = []){';
$source['db.php'] = $replaceOnce($source['db.php'], $needle, $needle."\n\tif (class_exists('ProfileRuntime', false)) ProfileRuntime::query();");
foreach (['head','start','tehnika','next_level','sadovnik','uhead','trofimm','workmans'] as $module) {
    $include = $module === 'head' ? 'layout_start($set[\'title\']);' : "include_once 'inc/".$module.".php';";
    $wrapped = "ProfileRuntime::begin('".$module."'); ".$include." ProfileRuntime::end('".$module."');";
    $conditional = 'if ($workerTick) '.$include;
    if (str_contains($source['index.php'], $conditional)) {
        $source['index.php'] = $replaceOnce($source['index.php'], $conditional, 'if ($workerTick) { '.$wrapped.' }');
    } else $source['index.php'] = $replaceOnce($source['index.php'], $include, $wrapped);
}
$include = "include_once 'inc/shop.php';";
$source['dispatch.php'] = $replaceOnce($source['dispatch.php'], $include, "ProfileRuntime::begin('shop'); ".$include." ProfileRuntime::end('shop');");
foreach ($source as $name => $content) {
    if (file_put_contents($target.'/'.$name, $content, LOCK_EX) === false) throw new RuntimeException('Не удалось записать overlay.');
}
echo "Созданы временные overlay index, db, bootstrap и dispatch; требуется kolhoz_test.\n";
