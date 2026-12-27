<?php

declare(strict_types=1);

function route_unavailable(): void
{
    http_response_code(404);
    echo '<div class="content">Раздел недоступен.</div>';
}

/** @param array<array-key, mixed> $query */
function route_shop_page(array $query): bool
{
    if (isset($query['shop']) && $query['shop'] == null) return true;
    if (isset($query['shop']) && is_string($query['shop']) && in_array($query['shop'], ROUTES_SHOP_VALUES, true)) {
        if ($query['shop'] !== 'helicopter' || isset($query['1']) || isset($query['2']) || isset($query['3']) || isset($query['4'])) return true;
    }
    return isset($query['workman']) || isset($query['trofim']);
}

/** @param array<array-key, mixed> $query */
function route_single_page(array $query): bool
{
    $keys = array_fill_keys(array_merge(array_keys(ROUTES_EARLY), array_keys(ROUTES_INDEPENDENT),
        ['obyv','admin','mailing','jalob','collective','gos','comp','goshistory','comphistory']), true);
    foreach ([ROUTES_FIRST, ROUTES_SECOND, ROUTES_TICKETS, ROUTES_PET, ROUTES_MAIN_PREFIX, ROUTES_MAIN_NEXT,
        ROUTES_MAIN_MIDDLE, ROUTES_MAIN_PUBLIC, ROUTES_MAIN_AFTER_PROFILE, ROUTES_MAIN_SOCIAL,
        ROUTES_MAIN_TAIL, ROUTES_SECONDARY_PREFIX, ROUTES_SECONDARY_SOCIAL, ROUTES_SECONDARY_TAIL,
        ROUTES_PROFILE_PRIMARY, ROUTES_PROFILE_SECONDARY, ROUTES_TARGET_PRIMARY, ROUTES_TARGET_SECONDARY] as $routes) {
        foreach ($routes as $route) $keys[$route[0]] = true;
    }
    if (route_help(ROUTES_HELP_PRIMARY, $query) !== null || route_help(ROUTES_HELP_SECONDARY, $query) !== null) $keys['help'] = true;
    if (route_shop_page($query)) {
        $keys['shop'] = true;
        if (!isset($query['shop'])) {
            if (isset($query['workman'])) $keys['workman'] = true;
            elseif (isset($query['trofim'])) $keys['trofim'] = true;
        }
    }
    $count = 0;
    foreach ($query as $key => $value) {
        if (!isset($value)) continue;
        if (isset($keys[$key])) { if (++$count > 1) return false; }
        elseif (!in_array($key, ['t', 'id', 'page'], true)) return false;
    }
    return true;
}

/** Поля, используемые страницей профиля и её вложенными модулями. */
function route_profile_columns(string $key): string
{
    $columns = [
        'user' => 'id,nick,level,brak,city,contacts,date,date_last,dostig,dostup,expdouble,garden_time,gardener,hydropinics_time,hydropinics_type,ip,money,name,plat_rol_time,pol,rating,rubies,scarecrow_time,status,tehnika,tel,time,time_drakon,time_shmel,time_start,time_yastreb,vetriak_time,conveyor,conveyor2,cultivator,cultivator2,cultivator_f,flowerbed,fooder,fooder2,harvester,harvester2,harvester_f,irregate,irregate_f,seeder,seeder2,seeder_f,soiler,soiler_f',
        'uf' => 'id,nick,level,hydropinics_time,hydropinics_type,scarecrow_time,time_drakon,time_shmel,time_yastreb',
        'upf' => 'id,nick,level,scarecrow_time,time_drakon,time_shmel,time_yastreb',
        'uo' => 'id,nick,level,hydropinics_time,hydropinics_type,scarecrow_time,time_drakon,time_shmel,time_yastreb',
        'uc' => 'id,nick,level,scarecrow_time,time_drakon,time_shmel,time_yastreb',
        'uw' => 'id,nick,level,scarecrow_time,time_drakon',
        'ug' => 'id,nick,level',
        'presents' => 'id,nick',
        'communication' => 'id,nick,rating',
        'dostig' => 'id,nick,agdlevel,agronom,bdlevel,botanik,dostig,gdlevel,kdlevel,kormer,master,mslevel,pdlevel,pgdlevel,ppdlevel,pugach,sadovod,sdlevel,tdlevel,tehnika,vdlevel,vodoley',
        'perevod' => 'id,nick', 'perevod2' => 'id,nick',
        'perevod3' => 'id,nick', 'perevod4' => 'id,nick',
    ];
    if (!isset($columns[$key])) throw new InvalidArgumentException('Неизвестный маршрут профиля');
    return implode(', ', array_map(static fn(string $column): string => '`'.$column.'`', explode(',', $columns[$key])));
}

/**
 * @param list<array{string, string, bool, int|null}> $routes
 * @param array<string, mixed> $query
 * @param array<string, mixed> $user
 * @param array<array-key, mixed>|null $profile
 */
function route_target_first(array $routes, array $query, array $user, ?array &$profile = null): ?string
{
    $profile = null;
    foreach ($routes as [$key, $path, $elysium, $minLevel]) {
        if (!isset($query[$key]) || !is_scalar($query[$key]) || ($elysium && $user['elysium_open'] != 1)
            || intval($query[$key]) == null || ($minLevel !== null && $user['level'] < $minLevel)) continue;
        $columns = route_profile_columns($key);
        $row = db_row("SELECT $columns FROM `kolhoz_user` WHERE `id` = ?", [(int)$query[$key]]);
        if ($row !== null) { $profile = $row; return $key; }
    }
    return null;
}

/**
 * @param list<array{string, int|null, string}> $routes
 * @param array<string, mixed> $query
 * @param array<array-key, mixed>|null $profile
 */
function route_profile_first(array $routes, array $query, ?array &$profile = null): ?string
{
    $profile = null;
    foreach ($routes as [$key, $minLevel]) {
        if (!isset($query[$key]) || !is_scalar($query[$key]) || intval($query[$key]) == null) continue;
        $columns = route_profile_columns($key);
        $row = db_row("SELECT $columns FROM `kolhoz_user` WHERE `id` = ?", [(int)$query[$key]]);
        if ($row !== null && ($minLevel === null || $row['level'] >= $minLevel)) {
            $profile = $row;
            return $key;
        }
    }
    return null;
}

/**
 * @param array<string, string> $routes
 * @param array<string, mixed> $query
 */
function route_help(array $routes, array $query): ?string
{
    if (!isset($query['help'])) return null;
    foreach ($routes as $value => $path) if ($query['help'] == $value) return $path;
    return null;
}

/**
 * @param list<array{string, string, int|null, 3?: string|null, 4?: bool}> $routes
 * @param array<string, mixed> $query
 */
function route_first(array $routes, array $query, mixed $level, bool $isAdmin = false): ?string
{
    foreach ($routes as $route) {
        [$key, $path, $minLevel] = $route;
        if (isset($query[$key]) && ($minLevel === null || $level >= $minLevel)
            && (!isset($route[3]) || !isset($query[$route[3]]))
            && (empty($route[4]) || $isAdmin)) {
            if ($path === ROUTE_LEGACY_ARENA) return $level < 25 ? ROUTE_NOT_FOUND : ROUTE_NOOP;
            return $path;
        }
    }
    return null;
}

/** @param array<string, mixed> $query */
function route_profile_requested(array $query): bool
{
    foreach ([ROUTES_PROFILE_PRIMARY, ROUTES_PROFILE_SECONDARY, ROUTES_TARGET_PRIMARY, ROUTES_TARGET_SECONDARY] as $routes) {
        foreach ($routes as $route) if (isset($query[$route[0]])) return true;
    }
    return false;
}
