<?php
// Инвентаризация GET-действий (SEC-05.03): файлы, где параметр $_GET[...] ведёт к изменению состояния
// (UPDATE/INSERT/DELETE, wallet/minus_*/plus_*) и редиректу. Запуск: php docker/find-actions.php > reports/get-actions.md
// Эвристика: файл попадает в отчёт, если в нём есть и изменяющий SQL/хелпер, и чтение $_GET.
chdir(dirname(__DIR__));

$skipDirs = ['vendor', 'tests', 'docker', 'docs', 'migrations', 'attic', '.git', 'images', 'img', 'zver'];
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = substr($f->getPathname(), 2);
    if (substr($p, -4) !== '.php') continue;
    $top = explode('/', $p)[0];
    if ($p === 'public/index.php' || in_array($top, $skipDirs, true) || strpos($p, 'inc/ter') === 0 || strpos($p, 'inc/lib/') === 0) continue;
    $files[] = $p;
}
sort($files);

// 1. Маршруты из index.php: файл → список GET-ключей маршрута
$routes = [];
$index = file_get_contents('public/index.php');
foreach (preg_split('/\R/', $index) as $line) {
    if (preg_match('#^\s*//#', $line)) continue; // отключённые маршруты
    if (preg_match_all("#isset\(\\\$_GET\['([^']+)'\]\)[^{]*\{\s*include(?:_once)?\s+'([^']+)'#", $line, $m, PREG_SET_ORDER)) {
        foreach ($m as $r) $routes[ltrim($r[2], './')][] = $r[1];
    }
}

// 2. Кто кого включает (по строковым литералам)
$includedBy = [];
$src = [];
foreach ($files as $p) {
    $src[$p] = file_get_contents($p);
    if (preg_match_all("#(?:include|require)(?:_once)?\s*\(?\s*['\"]([^'\"\$]+\.php)['\"]#", $src[$p], $m)) {
        foreach ($m[1] as $inc) {
            $base = dirname($p);
            foreach ([$inc, $base . '/' . $inc] as $cand) {
                $cand = preg_replace('#/\./#', '/', ltrim($cand, './'));
                if (isset($src[$cand]) || in_array($cand, $files, true)) $includedBy[$cand][] = $p;
            }
        }
    }
}
foreach ($routes as $file => $_) $routes[$file] = array_values(array_unique($routes[$file]));

// 3. Анализ файлов
$mutRe = '/\b(UPDATE|INSERT\s+INTO|DELETE\s+FROM|REPLACE\s+INTO)\b/i';
$helperRe = '/\b(minus_\w+|plus_\w+|wallet_(?:spend|add)|ct_wallet_\w+)\s*\(/';
$rows = [];
foreach ($files as $p) {
    $s = $src[$p];
    if (!preg_match_all("#\\\$_(?:GET|REQUEST)\[\s*['\"]([^'\"]+)['\"]\s*\]#", $s, $g)) continue;
    $hasMut = preg_match_all($mutRe, $s, $mm);
    $hasHelper = preg_match_all($helperRe, $s, $hh);
    if (!$hasMut && !$hasHelper) continue;
    $tables = [];
    if (preg_match_all('#(?:UPDATE|INSERT\s+INTO|DELETE\s+FROM|REPLACE\s+INTO)\s+`?(\w+)`?#i', $s, $tm)) {
        $tables = array_values(array_unique($tm[1]));
    }
    $helpers = $hasHelper ? array_values(array_unique(array_map(fn($x) => rtrim($x, ' ('), $hh[1]))) : [];
    $params = array_values(array_unique($g[1]));
    $redirect = preg_match('/header\s*\(\s*[\'"]Location/i', $s) ? 'да' : 'нет';
    $viaPost = preg_match('/\$_POST\[/', $s) ? 'да' : 'нет';
    $route = isset($routes[$p]) ? '?' . implode(', ?', $routes[$p]) : '';
    $by = isset($includedBy[$p]) ? array_values(array_unique($includedBy[$p])) : [];
    $rows[] = compact('p', 'route', 'params', 'tables', 'helpers', 'redirect', 'viaPost', 'by');
}

// 4. Вывод
$esc = fn($x) => str_replace('|', '\|', $x);
echo "# GET-действия: инвентаризация (SEC-05.03)\n\n";
echo "Сгенерировано `docker/find-actions.php`. Эвристика: файл читает `\$_GET`/`\$_REQUEST` и содержит изменяющий SQL или денежный хелпер. ";
echo "Это список-кандидат для партий SEC-05.04…: часть файлов обслуживает и отображение, и действие, а часть параметров — просто навигация.\n\n";
echo "Столбцы: **Маршрут** — GET-ключ из `index.php`; **Подключён из** — для файлов вне маршрутов; **Параметры** — все ключи `\$_GET` в файле; ";
echo "**Меняет** — таблицы из SQL и хелперы; **PRG** — есть `header(\"Location`; **POST** — файл читает и `\$_POST` (уже закрыт SEC-05.02).\n\n";
echo "Прочерк «—» в столбце маршрута: файл не включается по строковому литералу (динамический include или мёртвый код) — проверять вручную или в CLN-01.\n\n";
echo '**Всего файлов-кандидатов: ' . count($rows) . "**\n\n";

$groups = [];
foreach ($rows as $r) {
    $dir = dirname($r['p']);
    $groups[$dir === '.' ? '(корень)' : $dir][] = $r;
}
ksort($groups);
foreach ($groups as $dir => $list) {
    echo "## $dir\n\n| Файл | Маршрут / подключён из | Параметры | Меняет | PRG | POST |\n|---|---|---|---|---|---|\n";
    foreach ($list as $r) {
        $where = $r['route'] ?: ($r['by'] ? 'из ' . implode(', ', array_slice($r['by'], 0, 4)) . (count($r['by']) > 4 ? ' …' : '') : '—');
        $mut = array_merge($r['tables'], array_map(fn($h) => "$h()", $r['helpers']));
        echo '| `' . $r['p'] . '` | ' . $esc($where) . ' | ' . $esc(implode(', ', $r['params'])) . ' | '
            . $esc(implode(', ', $mut) ?: '—') . ' | ' . $r['redirect'] . ' | ' . $r['viaPost'] . " |\n";
    }
    echo "\n";
}
