<?php
/**
 * Поиск кандидатов на SQL-инъекции по простой taint-эвристике.
 * Запуск из корня: php docker/find-sqli.php > reports/sqli-candidates.md
 * Отчёт требует ручной проверки: безопасные запросы с intval()/my_esc() могут попасть в список.
 */

chdir(dirname(__DIR__));

$skipDirs = ['vendor', 'tests', 'docker', 'docs', 'migrations', 'attic', '.git', 'images', 'img', 'zver'];
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $file) {
    $path = substr($file->getPathname(), 2);
    if (substr($path, -4) !== '.php') {
        continue;
    }

    $top = explode('/', $path)[0];
    if (in_array($top, $skipDirs, true) || str_starts_with($path, 'inc/ter')) {
        continue;
    }
    $files[] = $path;
}
sort($files);

$sourcePattern = '/\$_(?:GET|POST|COOKIE|REQUEST|SERVER)\s*\[/';
$sqlPattern = '/\b(?:SELECT|INSERT|UPDATE|DELETE|REPLACE)\b/i';
$superglobalPattern = '/\$_(?:GET|POST|COOKIE|REQUEST|SERVER)\s*\[\s*[\'\"]([^\'\"]+)[\'\"]\s*\]/';
$assignmentPattern = '/\$([A-Za-z_]\w*)\s*=\s*(?:\$_(?:GET|POST|COOKIE|REQUEST|SERVER)\b|[^;\n]*\$_(?:GET|POST|COOKIE|REQUEST|SERVER)\b)/';
$sanitizerPattern = '/\b(?:intval|floatval|my_esc|hsc|filter_input|filter_var)\s*\(/';
$rows = [];

foreach ($files as $path) {
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        continue;
    }

    $tainted = [];
    $sources = [];
    foreach ($lines as $number => $line) {
        if (!preg_match($sourcePattern, $line)) {
            continue;
        }
        if (preg_match_all($superglobalPattern, $line, $matches)) {
            foreach ($matches[1] as $parameter) {
                $sources[] = '$_request[' . $parameter . ']';
            }
        }
        if (preg_match($assignmentPattern, $line, $match) && !preg_match($sanitizerPattern, $line)) {
            $tainted[] = '$' . $match[1];
        }
    }
    $tainted = array_values(array_unique($tainted));
    $sources = array_values(array_unique($sources));
    $taintedPattern = $tainted === []
        ? '/$a^/'
        : '/(?:' . implode('|', array_map('preg_quote', $tainted)) . ')/';

    foreach ($lines as $number => $line) {
        if (!preg_match($sqlPattern, $line)) {
            continue;
        }
        $hasDirectInput = preg_match($sourcePattern, $line) && !preg_match($sanitizerPattern, $line);
        $hasTaintedVariable = preg_match($taintedPattern, $line);
        if (!$hasDirectInput && !$hasTaintedVariable) {
            continue;
        }

        $risk = $hasDirectInput ? 'высокий' : 'средний';
        $snippet = trim(preg_replace('/\s+/', ' ', $line));
        if (strlen($snippet) > 180) {
            $snippet = substr($snippet, 0, 177) . '...';
        }
        $rows[] = [
            'path' => $path,
            'line' => $number + 1,
            'risk' => $risk,
            'taint' => implode(', ', array_merge($sources, $tainted)),
            'snippet' => str_replace('|', '\\|', $snippet),
        ];
    }
}

usort($rows, static function (array $left, array $right): int {
    $risk = ['высокий' => 0, 'средний' => 1];
    return [$risk[$left['risk']], $left['path'], $left['line']]
        <=> [$risk[$right['risk']], $right['path'], $right['line']];
});

echo "# Кандидаты на SQL-инъекции (SEC-06.02)\n\n";
echo "Сгенерировано `docker/find-sqli.php`. Эвристика ищет SQL рядом с пользовательским вводом "
    . "или с переменными, полученными из `\$_GET`, `\$_POST`, `\$_COOKIE`, `\$_REQUEST`, `\$_SERVER`.\n\n";
echo "Это не доказательство уязвимости: каждую строку нужно проверить вручную. `intval()`, `my_esc()` и аналогичные вызовы исключают прямой ввод, но не заменяют плейсхолдеры.\n\n";
echo '**Всего кандидатов: ' . count($rows) . "**\n\n";
echo "| Риск | Файл | Строка | Источник taint | Фрагмент |\n|---|---|---:|---|---|\n";
foreach ($rows as $row) {
    echo '| ' . $row['risk'] . ' | `' . $row['path'] . '` | ' . $row['line'] . ' | '
        . $row['taint'] . ' | ' . $row['snippet'] . " |\n";
}
