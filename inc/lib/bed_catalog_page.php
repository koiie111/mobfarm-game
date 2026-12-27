<?php
declare(strict_types=1);
require_once __DIR__ . '/plant_availability.php';

/**
 * Загружает страницу разрешённого каталога.
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $set
 * @return array{mixed, int, int}
 */
function bed_catalog_page(array $cfg, array $set): array
{
    $catalog=$cfg['catalog'];
    $where=$catalog==='kolhoz_plant' ? ' WHERE '.farm_available_sql() : '';
    $count=(int)db_val("SELECT COUNT(*) FROM `$catalog`$where");
    if ($count==0) echo 'Список пуст...';
    $pages=(int)k_page($count,$set['p_str']);
    $page=(int)page($pages);
    $start=(int)$set['p_str']*$page-(int)$set['p_str'];
    return [db_query("SELECT * FROM `$catalog`$where ORDER BY `level` ASC LIMIT ?, ?", [$start,(int)$set['p_str']]), $pages, $page];
}
