<?php
declare(strict_types=1);

/** Добавляет только недостающие стартовые пруды; игрок уже заблокирован. */
function pond_fill_initial_locked(int $uid): void
{
    $count=db_val('SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = ?',[$uid]);
    if ($count===null) throw new RuntimeException('Не удалось проверить начальные пруды');
    $missing=max(0,4-(int)$count);
    if ($missing===0) return;
    $values=implode(', ',array_fill(0,$missing,"(?, '1')"));
    $inserted=db_exec("INSERT INTO `kolhoz_ground_f` (`id_user`, `cultivator`) VALUES $values",array_fill(0,$missing,$uid));
    if ($inserted!==$missing || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось создать начальные пруды');
}

/** Проверяет и добирает пруды под блокировкой игрока. */
function pond_initialize(int $uid): bool
{
    return db_tx(static function () use ($uid): bool {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid])===null) return false;
        pond_fill_initial_locked($uid);
        return true;
    });
}
