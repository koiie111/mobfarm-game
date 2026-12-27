<?php
declare(strict_types=1);

// Пути поступают из git ls-files -z; частные файлы и архив не открываются.
$input = stream_get_contents(STDIN);
if ($input === false) {
    fwrite(STDERR, "Не удалось прочитать список PHP-файлов\n");
    exit(1);
}
$failed = false;
foreach (explode("\0", $input) as $path) {
    if ($path === '' || str_starts_with($path, 'attic/') || str_starts_with($path, 'vendor/')
        || $path === 'inc/config.local.php' || $path === '_cron/cron_key.php') continue;
    $bytes = file_get_contents($path);
    if ($bytes === false) {
        fwrite(STDERR, "Не удалось прочитать $path\n");
        $failed = true;
        continue;
    }
    $problems = [];
    if (str_starts_with($bytes, "\xef\xbb\xbf")) $problems[] = 'BOM';
    if (str_contains($bytes, "\r\n")) $problems[] = 'CRLF';
    if ($problems !== []) {
        fwrite(STDERR, $path . ': ' . implode(', ', $problems) . "\n");
        $failed = true;
    }
}
if ($failed) exit(1);
echo "OK: tracked PHP без BOM и CRLF\n";
