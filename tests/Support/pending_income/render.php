<?php
declare(strict_types=1);
function db_querll(string $query): never { throw new RuntimeException('Renderer must not change database'); }
require __DIR__.'/../../../inc/functions.php';
$GLOBALS['mc']=['nalog'=>10];
ob_start();
money('9007199254740993');
$html=ob_get_clean();
if (!str_contains($html,'9007199254740993 мон.') || !str_contains($html,'>900719925474099</span>')) throw new RuntimeException('Inaccurate income or tax');
echo "OK\n";
