<?php
require __DIR__ . '/../test_db_guard.php';
$_SESSION = [];
require __DIR__ . '/../../../inc/start_sess.php';
require __DIR__ . '/../../../inc/routes.php';
$before = db_query_stats()['number'];
$profile = null;
$profileKey = route_profile_first(ROUTES_PROFILE_PRIMARY, ['user' => '2'], $profile);
$profileQueries = db_query_stats()['number'] - $before;
echo json_encode([
    route_profile_first(ROUTES_PROFILE_PRIMARY, ['uc' => '2']),
    route_profile_first(ROUTES_PROFILE_SECONDARY, ['uc' => '2']),
    route_profile_first(ROUTES_PROFILE_PRIMARY, ['user' => '999999', 'uf' => '2']),
    route_profile_first(ROUTES_PROFILE_PRIMARY, ['user' => '2', 'uf' => '3']),
    route_profile_first(ROUTES_TARGET_PRIMARY, ['presents' => '999999', 'communication' => '2']),
    route_profile_first(ROUTES_TARGET_PRIMARY, ['presents' => '2', 'dostig' => '3']),
    route_target_first(ROUTES_TARGET_SECONDARY, ['perevod' => '999999', 'communication' => '2'], ['elysium_open' => 1, 'level' => 100]),
    route_target_first(ROUTES_TARGET_SECONDARY, ['perevod' => '2', 'dostig' => '3'], ['elysium_open' => 0, 'level' => 100]),
    route_target_first(ROUTES_TARGET_SECONDARY, ['perevod2' => '2'], ['elysium_open' => 1, 'level' => 99]),
    route_target_first(ROUTES_TARGET_SECONDARY, ['perevod2' => '2'], ['elysium_open' => 1, 'level' => 100]),
    $profileKey, (int)$profile['id'], $profileQueries,
]);
