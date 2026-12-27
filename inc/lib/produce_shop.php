<?php
declare(strict_types=1);

// Покупка товара вместе с изменением склада; блокировка игрока сериализует создание строки.
function produce_shop_buy(int $uid, string $kind, int $productId, int $price, int $count, ?callable $authorize = null): bool
{
    $types=['plant'=>['money', 'kolhoz_warehouse', 'id_plant'], 'recipe'=>['rubies', 'kolhoz_market', 'id_plant2']];
    if (!isset($types[$kind]) || $price < 0 || $count <= 0) return false;
    [$currency, $table, $column]=$types[$kind];
    return db_tx(function () use ($uid, $productId, $price, $count, $currency, $table, $column, $authorize) {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($price > 0 && !wallet_spend($uid, $currency, $price)) return false;
        $row=db_row("SELECT `id` FROM `$table` WHERE `id_user` = ? AND `$column` = ? AND `arena` = '0' LIMIT 1 FOR UPDATE", [$uid, $productId]);
        if ($row !== null) {
            $changed=db_exec("UPDATE `$table` SET " . ($table === 'kolhoz_warehouse' ? "`shop` = '1', " : "") . "`count` = `count` + ? WHERE `id` = ?", [$count, (int)$row['id']]);
        } else {
            $changed=db_exec("INSERT INTO `$table` SET " . ($table === 'kolhoz_warehouse' ? "`shop` = '1', " : "") . "`$column` = ?, `id_user` = ?, `count` = ?, `arena` = '0'", [$productId, $uid, $count]);
        }
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось сохранить товар без потерь');
        return true;
    });
}
