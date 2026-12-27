<?php
declare(strict_types=1);
require_once __DIR__.'/action_token.php';

/** Добавляет только недостающие стартовые загоны под уже удерживаемой блокировкой игрока. */
function petground_fill_initial_locked(int $uid): void
{
    $count=db_val('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = ?',[$uid]);
    if ($count===null) throw new RuntimeException('Не удалось проверить начальные загоны');
    $missing=max(0,4-(int)$count);
    if ($missing===0) return;
    $values=implode(', ',array_fill(0,$missing,'(?)'));
    if (db_exec("INSERT INTO `kolhoz_petground` (`id_user`) VALUES $values",array_fill(0,$missing,$uid))!==$missing) {
        throw new RuntimeException('Не удалось создать начальные загоны');
    }
}

function petground_initialize(int $uid): bool
{
    // Для полного набора не нужна блокировка. При нехватке пересчитываем места под блокировкой игрока.
    if (db_val('SELECT id FROM kolhoz_petground WHERE id_user = ? LIMIT 3, 1', [$uid]) !== null) return true;
    return db_tx(static function () use ($uid): bool {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid])===null) return false;
        petground_fill_initial_locked($uid);
        return true;
    });
}

/** @return array{bool, int, bool} */
function petground_purchase(int $uid, mixed $token): array
{
    $cost=0; $short=false;
    $bought=db_tx(static function () use ($uid,$token,&$cost,&$short): bool {
        $user=db_row('SELECT `id`,`level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || (int)$user['level']<10) return false;
        if (!action_token_consume_tx($uid,'pet_new_ground',$token)) return false;
        // Раньше при двух загонах добавлялись четыре; теперь только недостающие два.
        petground_fill_initial_locked($uid);
        $count=(int)db_val('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = ?',[$uid]);
        if ($count>=40) return false;
        $cost=(int)cpg($count);
        if ($cost<0) throw new RuntimeException('Недопустимая стоимость загона');
        if ($cost>0 && !wallet_spend($uid,'rubies',$cost)) { $short=true; return false; }
        if (db_exec('INSERT INTO `kolhoz_petground` (`id_user`) VALUES (?)',[$uid])!==1) throw new RuntimeException('Не удалось создать загон');
        return true;
    });
    return [$bought,$cost,$short];
}
