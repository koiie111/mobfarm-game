<?php
declare(strict_types=1);
/**
 * @param (callable(): bool)|null $authorize
 * @return array{bool, int, bool}
 */
function manual_ground_purchase(int $uid, string $kind, ?callable $authorize=null): array
{
    $types=['pond'=>['kolhoz_ground_f',45,'cpg'], 'farm'=>['kolhoz_ground',40,'cpg'], 'cellar'=>['kolhoz_polka2',40,'cpf'], 'pet'=>['kolhoz_petground',40,'cpg'], 'tree'=>['kolhoz_treeground',40,'cpg']];
    if (!isset($types[$kind])) throw new \InvalidArgumentException('Неизвестный участок');
    [$table,$limit,$priceFunction]=$types[$kind];
    $failure=[false,0,false];
    $result=db_tx(function () use ($uid,$kind,$table,$limit,$priceFunction,$authorize,&$failure) {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid])===null) return false;
        if ($authorize !== null && !$authorize()) return false;
        $count=db_val("SELECT COUNT(*) FROM `$table` WHERE `id_user` = ?", [$uid]);
        if ($count===null) throw new \RuntimeException('Не удалось прочитать участки');
        $count=(int)$count;
        if ($count >= $limit) return false;
        $cost=(int)($priceFunction==='cpf' ? cpf($count) : cpg($count));
        if ($cost<0) throw new \RuntimeException('Недопустимая стоимость участка');
        if ($cost===0 && $kind==='cellar') return false;
        if ($cost>0 && !wallet_spend($uid,'rubies',$cost)) { $failure=[false,$cost,true]; return false; }
        $n=db_exec("INSERT INTO `$table` (`id_user`) VALUES (?)", [$uid]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось создать участок');
        return [true,$cost,false];
    });
    return $result === false ? $failure : $result;
}
