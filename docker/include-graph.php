<?php
// CLN-01: статический анализ только отслеживаемых PHP-файлов; приложение не исполняется.
declare(strict_types=1);

$options = getopt('', ['root:', 'routes:', 'reached-json']);
$root = realpath($options['root'] ?? dirname(__DIR__));
if ($root === false || !is_dir($root)) { fwrite(STDERR, "Не найден каталог проекта.\n"); exit(1); }
function gitOutput(string $root, array $args): string {
    $p = proc_open(array_merge(['git', '-C', $root], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Не удалось запустить git.');
    $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($p) !== 0) throw new RuntimeException('Ошибка git: ' . $err);
    return $out;
}
function safeName(string $name): bool {
    $parts = explode('/', $name);
    foreach ($parts as $part) if ($part === '' || $part === '..' || str_starts_with($part, '.')) return false;
    if (in_array($parts[0], ['tests','vendor','docker','docs','migrations','ops','attic','reports','images','img','zver'], true)) return false;
    if (preg_match('/^config(?:[._-].*)?\.php$/iD', basename($name)) || strtolower(basename($name)) === 'cron_key.php') return false;
    return str_ends_with(strtolower($name), '.php');
}
function safeTrackedFile(string $root, string $path): bool {
    $current = $root;
    foreach (explode('/', $path) as $part) {
        $current .= '/' . $part;
        if (is_link($current)) return false;
    }
    $resolved = realpath($current);
    return $resolved !== false && str_starts_with($resolved, $root.'/') && is_file($resolved);
}
function lexical(string $path): string {
    $absolute = str_starts_with($path, '/'); $out = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') { if ($out && end($out) !== '..') array_pop($out); elseif (!$absolute) $out[] = '..'; }
        else $out[] = $part;
    }
    return ($absolute ? '/' : '') . implode('/', $out);
}
function constantString(string $raw): string {
    $quote = $raw[0]; $body = substr($raw, 1, -1);
    return $quote === "'" ? preg_replace_callback("/\\\\([\\\\'])/", static fn($m) => $m[1], $body) : stripcslashes($body);
}
// Никаких eval: только литералы, конкатенация, __DIR__/__FILE__, dirname и $doc_root.
function atom(array $t, int &$i, string $file, string $root): ?string {
    if (!isset($t[$i])) return null;
    [$id, $value] = $t[$i++];
    if ($id === T_CONSTANT_ENCAPSED_STRING) return constantString($value);
    if ($id === T_DIR) return dirname($file);
    if ($id === T_FILE) return $file;
    if ($id === T_VARIABLE && $value === '$doc_root') return $root;
    if ($value === '(') { $s = expression($t, $i, $file, $root); if (($t[$i][1] ?? null) !== ')') return null; $i++; return $s; }
    if ($id === T_STRING && strtolower($value) === 'dirname' && ($t[$i][1] ?? null) === '(') {
        $i++; $s = expression($t, $i, $file, $root); if ($s === null) return null;
        $level = 1;
        if (($t[$i][1] ?? null) === ',') { $i++; if (($t[$i][0] ?? null) !== T_LNUMBER) return null; $level = (int)$t[$i++][1]; }
        if (($t[$i][1] ?? null) !== ')' || $level < 1 || $level > 10) return null;
        $i++; return dirname($s, $level);
    }
    return null;
}
function expression(array $t, int &$i, string $file, string $root): ?string {
    $out = atom($t, $i, $file, $root); if ($out === null) return null;
    while (($t[$i][1] ?? null) === '.') { $i++; $next = atom($t, $i, $file, $root); if ($next === null) return null; $out .= $next; }
    return $out;
}
function includes(string $source, string $file, string $root): array {
    $tokens = token_get_all($source); $out = [];
    $includeIds = [T_INCLUDE,T_INCLUDE_ONCE,T_REQUIRE,T_REQUIRE_ONCE];
    foreach ($tokens as $index => $token) {
        if (!is_array($token) || !in_array($token[0], $includeIds, true)) continue;
        $expr = [];
        for ($j = $index + 1, $n = count($tokens); $j < $n; $j++) {
            $item = $tokens[$j]; $id = is_array($item) ? $item[0] : null; $v = is_array($item) ? $item[1] : $item;
            if (in_array($id, [T_WHITESPACE,T_COMMENT,T_DOC_COMMENT], true)) continue;
            if ($v === ';' || $id === T_CLOSE_TAG) break;
            $expr[] = [$id, $v];
        }
        $i = 0; $value = expression($expr, $i, $file, $root);
        $out[] = ['line'=>$token[2], 'value'=>($value !== null && $i === count($expr)) ? $value : null];
    }
    return $out;
}
// Только литералы массивов ROUTES_*, на которые ссылается активный диспетчер.
// Код маршрутизатора не подключается и не исполняется; условия не вычисляются.
function routeTablePaths(string $routesSource, string $dispatchSource): array {
    $used=[];
    foreach (token_get_all($dispatchSource) as $token) {
        if (is_array($token) && $token[0] === T_STRING && str_starts_with($token[1], 'ROUTES_')) $used[$token[1]]=true;
    }
    $tokens=token_get_all($routesSource); $paths=[];
    for ($i=0, $n=count($tokens); $i<$n; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_CONST) continue;
        $j=$i+1;
        while ($j<$n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
        if (!isset($tokens[$j]) || !is_array($tokens[$j]) || !isset($used[$tokens[$j][1]])) continue;
        while ($j<$n && $tokens[$j] !== ';') {
            $token=$tokens[$j++];
            if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
                $value=constantString($token[1]);
                if (safeName($value)) $paths[$value]=true;
            }
        }
        $i=$j;
    }
    return array_keys($paths);
}
$tracked = [];
foreach (explode("\0", gitOutput($root, ['ls-files', '-z'])) as $path) {
    if ($path !== '' && safeName($path) && safeTrackedFile($root, $path)) $tracked[$path] = true;
}
$web = isset($tracked['public/index.php']) ? 'public/' : '';
$roots = [$web.'index.php',$web.'guest.php',$web.'toponline.php','inc/Pet/Cron24441.php','zags/index.php'];
foreach (array_keys($tracked) as $path) if (preg_match('~^_cron/[^/]+\.php$~', $path)) $roots[] = $path;
if (isset($options['routes'])) {
    $manifest = realpath($options['routes']);
    if ($manifest === false || !str_starts_with($manifest, $root.'/') || is_link($options['routes']) || !preg_match('/^include-graph-routes(?:-[a-z0-9_-]+)?\.json$/iD', basename($manifest))) throw new RuntimeException('Недопустимый файл маршрутов.');
    $routes = json_decode((string)file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($routes) || !array_is_list($routes)) throw new RuntimeException('Маршруты должны быть JSON-массивом путей.');
    foreach ($routes as $path) {
        if (!is_string($path) || !safeName($path)) throw new RuntimeException('Недопустимый путь маршрута.');
        $roots[] = $path;
    }
}
$roots = array_values(array_unique($roots)); sort($roots);
$missingRoots = array_values(array_filter($roots, static fn($p) => !isset($tracked[$p])));
$queue = array_values(array_filter($roots, static fn($p) => isset($tracked[$p]))); $seen=[]; $dynamic=[]; $missing=[]; $private=[];
while ($queue) {
    $path = array_shift($queue); if (isset($seen[$path])) continue; $seen[$path] = true;
    $source = file_get_contents($root.'/'.$path); if ($source === false) throw new RuntimeException('Не удалось прочитать '.$path);
    if ($path === 'inc/dispatch.php' && isset($tracked['inc/routes.php'])) {
        $routeSource=file_get_contents($root.'/inc/routes.php');
        if ($routeSource === false) throw new RuntimeException('Не удалось прочитать таблицу маршрутов.');
        foreach (routeTablePaths($routeSource, $source) as $route) {
            if (isset($tracked[$route])) $queue[]=$route;
            else $missing[]='inc/routes.php → '.$route;
        }
    }
    foreach (includes($source, $root.'/'.$path, $root) as $edge) {
        $location = $path.':'.$edge['line']; $value = $edge['value'];
        if ($value === null || $value === '') { $dynamic[] = $location; continue; }
        $bases = str_starts_with($value, '/') ? [$value] : [$root.'/'.$value, dirname($root.'/'.$path).'/'.$value];
        $found=false; $blocked=false;
        foreach (array_unique($bases) as $candidate) {
            $candidate=lexical($candidate);
            if (!str_starts_with($candidate, $root.'/')) continue;
            $relative=substr($candidate, strlen($root)+1);
            if (!safeName($relative)) { $blocked=true; continue; }
            if (isset($tracked[$relative])) { $queue[]=$relative; $found=true; }
        }
        if (!$found && $blocked) $private[]=$location;
        elseif (!$found) {
            $display = str_starts_with($value, $root.'/') ? substr($value, strlen($root)+1) : (str_starts_with($value, '/') ? '[внешний абсолютный путь]' : $value);
            $missing[]=$location.' → '.str_replace(["\n","\r"], '', $display);
        }
    }
}
if (isset($options['reached-json'])) {
    $paths=array_keys($seen); sort($paths);
    echo json_encode($paths, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
    exit(0);
}
$unseen = array_diff_key($tracked, $seen); ksort($unseen); sort($dynamic); sort($missing); sort($private);
$dates=[]; $date=null;
foreach (explode("\n", gitOutput($root, ['log','--format=@@%cs','--name-only','--'])) as $line) {
    if (str_starts_with($line, '@@')) $date=substr($line, 2);
    elseif ($date !== null && isset($unseen[$line]) && !isset($dates[$line])) $dates[$line]=$date;
}
function cell(string $s): string { return str_replace(['|',"\n","\r"], ['\\|',' ',' '], $s); }
echo "# CLN-01: статический граф подключений\n\n";
echo "Основа HEAD: `".trim(gitOutput($root, ['rev-parse', '--verify', 'HEAD']))."`; анализируется текущее содержимое tracked файлов.\n\n";
echo "Анализирует только tracked PHP и литеральные пути, включая используемые диспетчером массивы маршрутов и whitelist админки. Неразрешённые динамические подключения могут достигать любого кандидата: **это не разрешение удалять или переносить файлы**. Условия исполнения и права не вычисляются; закомментированный код не считается подключением. Секретные конфиги, ключи, дампы и медиа не читаются.\n\n";
echo 'Корни: '.implode(', ', array_map(static fn($p) => '`'.cell($p).'`', $roots)).".\n\n";
echo 'Достигнуто: '.count($seen).'; не найдено статически: '.count($unseen).'; динамических include: '.count($dynamic).'; неразрешённых путей: '.count($missing).".\n\n";
echo "## Статически достижимые пути\n\n";
$reached=array_keys($seen); sort($reached);
foreach ($reached as $path) echo '- `'.cell($path)."`\n";
echo "\n## Доказанно недостижимые\n\nГраф сам по себе не доказывает недостижимость при неразрешённых динамических подключениях; см. отдельную ручную сверку кандидатов.\n\n";
echo "## Неизвестная достижимость: не найдено статически\n\nОтсутствие в графе не доказывает недостижимость.\n\n| Файл | Байт | Дата последнего коммита |\n|---|---:|---|\n";
foreach ($unseen as $path => $_) echo '| `'.cell($path).'` | '.filesize($root.'/'.$path).' | '.($dates[$path] ?? 'нет данных')." |\n";
echo "\n## Динамические или неподдержанные подключения\n\n";
foreach ($dynamic as $line) echo '- `'.cell($line)."`\n";
if (!$dynamic) echo "Нет.\n";
echo "\n## Отсутствующие объявленные корни и маршруты\n\n";
foreach ($missingRoots as $line) echo '- `'.cell($line)."`\n";
if (!$missingRoots) echo "Нет.\n";
echo "\n## Неразрешённые пути\n\n";
foreach ($missing as $line) echo '- `'.cell($line)."`\n";
if (!$missing) echo "Нет.\n";
echo "\n## Пути вне анализируемой области\n\n";
echo "Конфигурация/ключи и другие непрограммные подключения не читаются; позиции: ".count($private).".\n\n";
echo "Пути активных таблиц `inc/routes.php` извлекаются по ссылкам из `inc/dispatch.php`. Для дополнительных вручную проверенных корней можно передать `--routes=...`: JSON-массив PHP-путей добавляется к корням. Для перечня достигнутых путей используйте `--reached-json`. Условия маршрутов анализатор не исполняет.\n";
