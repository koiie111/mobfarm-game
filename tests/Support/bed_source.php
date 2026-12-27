<?php
declare(strict_types=1);

/** Применяет подмены БД и генератора тестового пространства имён к общему обработчику. */
function test_bed_source(string $wrapper, string $action): string
{
    require_once __DIR__.'/../../inc/lib/beds.php';
    $helper = file_get_contents(__DIR__.'/../../inc/lib/bed_'.$action.'.php');
    $source = str_replace('declare(strict_types=1);', '', $helper).'?>'.$wrapper;
    return preg_replace('~^require_once [^;]+;~m', '', $source);
}
