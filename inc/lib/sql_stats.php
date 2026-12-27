<?php
declare(strict_types=1);

/** @return array{number:int,time:float,log:list<string>} */
function &db_query_stats(): array
{
    static $stats = ['number' => 0, 'time' => 0.0, 'log' => []];
    return $stats;
}

function db_query_stats_record(float $elapsed): void
{
    $stats = &db_query_stats();
    ++$stats['number'];
    $stats['time'] += $elapsed;
    if (getenv('DEBUG_SQL') === '1') {
        $stats['log'][] = number_format($elapsed * 1000, 3, '.', '').' мс';
    }
}
