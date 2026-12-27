<?php
/**
 * Эвристическая инвентаризация записей баланса из снимка.
 * Запуск из корня: php docker/find-balance-writes.php > reports/balance-writes.md
 */
chdir(dirname(__DIR__));

$skipDirs = ['vendor', 'tests', 'docker', 'docs', 'migrations', 'attic', '.git', 'images', 'img', 'zver'];
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    $path = substr($file->getPathname(), 2);
    if (substr($path, -4) === '.php' && !in_array(explode('/', $path)[0], $skipDirs, true) && !str_starts_with($path, 'inc/ter')) {
        $files[] = $path;
    }
}
sort($files);
$rows = [];
foreach ($files as $path) {
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        continue;
    }
    foreach ($lines as $number => $line) {
        if (!preg_match('/\bUPDATE\s+[`\'" ]*kolhoz_(?:user|collective)\b/i', $line)) {
            continue;
        }
        // Встречаются и интерполяция SQL, и параметры db_exec на следующих строках.
        $statement = $line;
        for ($i = $number + 1; $i < count($lines) && $i <= $number + 15 && !str_contains($statement, ';'); $i++) {
            $statement .= ' ' . $lines[$i];
        }
        if (!preg_match_all('/\$([a-zA-Z_]\w*)\s*\[\s*[\'"`]?\s*(money|rubies|rating|euro|zkl|almaz)\s*[\'"`]?\s*\]\s*([+-])/', $statement, $matches, PREG_SET_ORDER)) {
            continue;
        }
        $context = implode("\n", array_slice($lines, max(0, $number - 12), min(13, $number + 1)));
        foreach ($matches as $match) {
            $currency = $match[2];
            // Условие поблизости — только подсказка, а не доказательство корректной проверки.
            $check = preg_match('/\$' . preg_quote($match[1], '/') . '\s*\[\s*[\'"`]?\s*' . preg_quote($currency, '/') . '\s*[\'"`]?\s*\]\s*>=/', $context) ? 'да' : 'не найдена';
            $rows[] = [$path, $number + 1, $currency, $match[3], $check];
        }
    }
}
echo "# Кандидаты: запись баланса из снимка (ECO-03.01)\n\n";
echo "Сгенерировано `docker/find-balance-writes.php`. Эвристика ищет UPDATE kolhoz_user/kolhoz_collective и арифметику над полем снимка в том же выражении, включая параметры запроса. Проверка `>=` ищется в текущей и 12 предыдущих строках.\n\n";
echo "Это кандидаты для ручной проверки: возможны пропуски (в том числе вычисления в отдельных переменных, другие таблицы и операции) и ложные совпадения; наличие проверки рядом не подтверждает её правильность. Отчёт не содержит строк SQL или данных игроков.\n\n";
echo '**Всего кандидатов: ' . count($rows) . "**\n\n";
echo "| Файл | Строка UPDATE | Валюта | Знак | Проверка >= рядом |\n|---|---:|---|:---:|---|\n";
foreach ($rows as $row) {
    echo '| `' . $row[0] . '` | ' . $row[1] . ' | `' . $row[2] . '` | ' . $row[3] . ' | ' . $row[4] . " |\n";
}
