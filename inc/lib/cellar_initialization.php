<?php
declare(strict_types=1);

/** Добавляет недостающие стартовые полки; вызывающий уже заблокировал игрока. */
function cellar_fill_initial_locked(int $uid): void
{
    $count=db_val('SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = ?',[$uid]);
    if ($count === null) throw new RuntimeException('Не удалось проверить начальные полки');
    $missing=max(0,4-(int)$count);
    if ($missing===0) return;
    $values=implode(', ',array_fill(0,$missing,"(?, '1')"));
    $changed=db_exec("INSERT INTO `kolhoz_polka2` (`id_user`,`cultivator2`) VALUES $values",array_fill(0,$missing,$uid));
    if ($changed!==$missing || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось создать начальные полки');
}

/** Сериализует первоначальное создание полок по строке игрока. */
function cellar_initialize(int $uid): bool
{
    return db_tx(static function () use ($uid): bool {
        if (db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]) === null) return false;
        cellar_fill_initial_locked($uid);
        return true;
    });
}
