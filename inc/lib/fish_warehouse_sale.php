<?php
declare(strict_types=1);
require_once __DIR__.'/warehouse_sale.php';

/**
 * Возвращает true при продаже; false при отсутствии товара/несовпадении nonce.
 * Все суммы и вспомогательные значения начисляются в одной транзакции.
 */
function fish_warehouse_sale(int $uid, ?int $itemId, bool $fish, int $time, mixed $token, ?int $collectiveId): bool
{
    return db_tx(static function () use ($uid,$itemId,$fish,$time,$token,$collectiveId): bool {
        // Совместимый с действующими начислениями порядок: игрок, колхоз, членство, склад.
        $user=warehouse_sale_row('SELECT `id`, `double_res` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,'fish_warehouse_sale',$token)) return false;
        $collective=null;
        if ($collectiveId !== null && $collectiveId>0) {
            $collective=warehouse_sale_collective($collectiveId, 'nalog');
            if (!$collective || !warehouse_sale_row('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? FOR UPDATE',[$uid,$collectiveId])) return false;
        }
        $where=$itemId===null ? ' AND `fish` = ?' : ' AND `id` = ?';
        $params=[$uid,$itemId===null ? ($fish ? '1' : '0') : $itemId];
        $result=db_run('SELECT `id`,`id_plant`,`count` FROM `kolhoz_warehouse_f` WHERE `id_user` = ?'.$where.' ORDER BY `id` FOR UPDATE',$params);
        if (!($result instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать склад');
        $rows=mysqli_fetch_all($result,MYSQLI_ASSOC); mysqli_free_result($result);
        if (!$rows) return false;
        $multiplier=(int)$user['double_res']>$time ? 2 : 1;
        $table='kolhoz_fish'; $total='0';
        foreach ($rows as $row) {
            $plant=warehouse_sale_row("SELECT `money`,`count` FROM `$table` WHERE `id` = ?",[(int)$row['id_plant']]);
            if (!$plant || sale_decimal_parts((string)$plant['count'])[0]==='0') throw new DomainException('Невозможно продать товар: отсутствует описание или количество в справочнике.');
            if ($itemId===null) {
                // Прежняя формула общего счёта умножает накопленный итог на бонус после каждой строки.
                $amount=sale_floor_ratio((string)$plant['money'],(string)$row['count'],(string)$plant['count']);
                $total=sale_integer_multiply(sale_integer_add($total,$amount),(string)$multiplier);
            } else {
                $total=sale_floor_ratio((string)$plant['money'],(string)$row['count'],(string)$plant['count'],$multiplier);
            }
            if (strlen($total)>65) throw new RuntimeException('Сумма продажи слишком велика');
        }
        $tax='0'; $rate=$collective !== null ? wallet_decimal_string((string)$collective['nalog']) : '0';
        $taxed=$rate!=='0' && !str_starts_with($rate,'-');
        if ($taxed) $tax=sale_floor_ratio($total,$rate,'100');
        if (sale_integer_compare($total,$tax)>0) wallet_add($uid,'money',sale_integer_subtract($total,$tax));
        foreach ($rows as $row) {
            $n=db_exec('DELETE FROM `kolhoz_warehouse_f` WHERE `id` = ? AND `id_user` = ?',[(int)$row['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось списать товар');
        }
        $n=db_exec('UPDATE `kolhoz_user` SET `umoney` = CAST(? AS DECIMAL(65,0)) WHERE `id` = ?',[$total,$uid]);
        if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось сохранить итог продажи');
        $stored=warehouse_sale_row('SELECT `umoney` FROM `kolhoz_user` WHERE `id` = ?',[$uid]);
        if (!$stored || wallet_decimal_string((string)$stored['umoney'])!==$total) throw new RuntimeException('Тип счётчика не сохраняет итог продажи');
        if ($collective !== null && $taxed) {
            $n=db_exec("INSERT INTO `kolhoz_collective_cash` (`id_user`,`id_collective`,`count`,`type`,`time`) VALUES (?, ?, ?, 'money', ?)",[$uid,(int)$collective['id'],$tax,$time]);
            if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось записать налог');
            if ($tax!=='0') ct_wallet_add((int)$collective['id'],'money',$tax);
        }
        return true;
    });
}
