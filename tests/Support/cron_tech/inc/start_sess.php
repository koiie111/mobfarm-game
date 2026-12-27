<?php
$keys = ['time_drakon','time_yastreb','time_shmel','hydropinics_time','hydropinics_type','scarecrow_time','vetriak_time','seeder_f','harvester_f','soiler_f','irregate_f','cultivator_f','seeder','seeder2','fooder2','harvester','harvester2','soiler','flowerbed','irregate','conveyor','conveyor2','conveyor3','fooder','cultivator','seeder_sh','harvester_sh','soiler_sh','irregate_sh','cultivator_sh'];
$base = array_fill_keys($keys, 0) + ['rating' => 0, 'vodoley' => 0];
$boosted = $base; $boosted['id'] = 1; $boosted['time_drakon'] = time() + 1000;
$plain = $base; $plain['id'] = 2;
$users = getenv('CRON_REVERSE') ? [$plain, $boosted] : [$boosted, $plain];
$ratings = [];
function db_query($sql) {
    global $users, $ratings;
    if (str_starts_with($sql, 'SELECT * FROM `kolhoz_user`')) return (object)['rows' => $users];
    if (str_starts_with($sql, 'SELECT COUNT(*)')) return (object)['count' => str_contains($sql, '`time_water`') ? 1 : 0];
    if (str_starts_with($sql, 'SELECT * FROM `kolhoz_ground`')) return (object)['rows' => [['id' => 1, 'time' => time() + 10000]]];
    if (preg_match("/SET `rating` = '([^']+)' WHERE `id` = '([^']+)'/", $sql, $m)) $ratings[$m[2]] = (float)$m[1];
    return (object)['rows' => []];
}
function db_fetch_array($result) { return array_shift($result->rows); }
function db_result($result, $index) { return $result->count; }
register_shutdown_function(function () use (&$ratings) { ksort($ratings); echo json_encode($ratings); });
