<?php

declare(strict_types=1);

require_once __DIR__.'/view.php';

function layout_start(string $title): void
{
    static $started = false;
    if ($started) return;
    $started = true;
    ob_start();
    require dirname(__DIR__).'/views/header.php';
}

/** Возвращает true только при первом выводе подвала в этом запросе. */
function layout_end(): bool
{
    static $finished = false;
    if ($finished) return false;
    $finished = true;
    // Контекст существующего подвала и его периодических задач.
    global $ku, $time, $mc, $level, $kr, $bigl, $dexp, $set, $money_new, $rubies_new, $for24_theme;
    require dirname(__DIR__).'/views/footer.php';
    return true;
}
