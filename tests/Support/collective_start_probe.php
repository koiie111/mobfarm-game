<?php
declare(strict_types=1);

// Синтетический запуск реального start.php: COUNT видит запись, следующий SELECT — нет.
set_error_handler(static function (int $severity, string $message): never { throw new ErrorException($message, 0, $severity); });
function db_row(string $sql, array $params = []): ?array { return null; }
function db_val(string $sql, array $params = []): mixed { return null; }
function db_exec(string $sql, array $params = []): int { return 1; }
function db_querll(string $sql, array $params = []): string { return $sql; }
function db_query(string $sql, array $params = []): string { return $sql; }
function db_result(string $query, int $row = 0, int $field = 0): int { return str_contains($query, 'kolhoz_collective_user') ? 1 : 0; }
function db_fetch_array(string $query): array|false
{
    if (str_contains($query, 'kolhoz_collective_gos')) return ['time' => time() + 3600];
    return false;
}
function csrf_token(): string { return 'synthetic'; }
$ku=['id'=>3, 'ikonka'=>2, 'date_last'=>time(), 'expdouble'=>'Mon'];
$time=time();
$_GET=[];
$_SESSION=[];
if (($argv[1] ?? '') === 'start') {
    include __DIR__ . '/../../inc/start.php';
    if (isset($mc) || isset($mcu)) throw new RuntimeException('Phantom collective');
    echo "OK\n";
    exit;
}
require_once __DIR__ . '/../../inc/functions.php';
if (($argv[1] ?? '') === 'taxed') $mc = ['nalog' => 10];
ob_start();
money(125);
$output = ob_get_clean();
if (!str_contains($output, '125 мон.')) throw new RuntimeException('Unexpected income');
if (($argv[1] ?? '') === 'taxed') {
    if (!str_contains($output, 'колхозный налог') || !str_contains($output, '>12</span>')) throw new RuntimeException('Unexpected tax');
} elseif (str_contains($output, 'колхозный налог')) throw new RuntimeException('Unexpected tax');
echo "OK\n";
