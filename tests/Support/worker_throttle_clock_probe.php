<?php
namespace WorkerClockProbe;

function db_tx(callable $callback): bool { return $callback(); }
function db_row(string $sql, array $parameters): array { $GLOBALS['probe_events'][] = 'lock'; return ['worker_next_tick_us' => 0]; }
function db_exec(string $sql, array $parameters): int { $GLOBALS['probe_events'][] = $parameters[0]; return 1; }
function mysqli_warning_count(mixed $connection): int { return 0; }
function microtime(): string { $GLOBALS['probe_events'][] = 'clock'; return '0.00000100 100'; }
$GLOBALS['probe_events'] = [];
$GLOBALS['db'] = null;
$source = file_get_contents(__DIR__ . '/../../inc/lib/worker_throttle.php');
if ($source === false) throw new \RuntimeException('Источник не прочитан');
eval('namespace WorkerClockProbe;' . str_replace(["<?php", 'declare(strict_types=1);'], '', $source));
worker_tick_claim(3, null, 1);
echo json_encode($GLOBALS['probe_events'], JSON_THROW_ON_ERROR);
