<?php
declare(strict_types=1);

/**
 * Только действующие семейства. Названия таблиц, колонок и маршрутов
 * выбираются здесь, независимо от содержимого запроса.
 * @return array{name:string,route:string,prefix:string,suffix:string,cellar:bool,pond:bool,table:string,plant_column:string,catalog:string}
 */
function bed_config(string $name): array
{
    [$route, $prefix, $table, $catalog] = match ($name) {
        'ground' => ['myfarm', 'farm', 'kolhoz_ground', 'kolhoz_plant'],
        'polka2' => ['mycellar', 'cellar', 'kolhoz_polka2', 'kolhoz_plant2'],
        'ground_f' => ['f_myfarm', 'pond', 'kolhoz_ground_f', 'kolhoz_fish'],
        default => throw new InvalidArgumentException('Неизвестный тип участка'),
    };
    $suffix = $name === 'polka2' ? '2' : '';
    return [
        'name' => $name, 'route' => $route, 'prefix' => $prefix, 'suffix' => $suffix,
        'cellar' => $name === 'polka2', 'pond' => $name === 'ground_f',
        'table' => $table, 'plant_column' => 'id_plant'.$suffix, 'catalog' => $catalog,
    ];
}

/**
 * Переход от флагов старых страниц. Отсутствие флага отличается от нуля.
 * @param array<string,mixed> $vars
 * @return array<string,mixed>
 */
function bed_effects(array $vars): array
{
    static $keys = null;
    $keys ??= array_flip([
        'hp_act','hp_ps','mc_hp_act','mc_hp_ps','sc_act','vtr_act','drakon_act',
        'shmel_act','shmel2_act','school_act','lib_act','dexp','dexp5','opyt1_act',
        'irregate_act','irregate_act_mnp','irregate_act_m',
        'irregate_f_act','irregate_f_act_mnp','irregate_f_act_m',
        'cultivator_act','cultivator2_act','cultivator_f_act',
        'seeder_act','seeder2_act','seeder_f_act',
        'seeder_act_skid','seeder2_act_skid','seeder_f_act_skid',
        'soiler_act','soiler2_act','soiler_f_act',
        'harvester_act','harvester2_act','harvester_f_act',
        'yastreb_act','yastreb2_act','greenhouse_act','greenhouse_ps',
    ]);
    return array_intersect_key($vars, $keys);
}
