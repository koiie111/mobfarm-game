<?php
declare(strict_types=1);
/**
 * @return array<string, int>|null
 */
function house_costs(int $level): ?array
{
    return [
        0=>['nail'=>50, 'board'=>100],
        1=>['nail'=>400, 'board'=>200],
        2=>['nail'=>400, 'board'=>200, 'brick'=>50],
        3=>['nail'=>200, 'board'=>400, 'brick'=>100],
        4=>['nail'=>400, 'board'=>400, 'brick'=>100, 'voilok'=>50],
        5=>['nail'=>400, 'board'=>450, 'brick'=>150, 'voilok'=>100],
    ][$level] ?? null;
}
function house_upgrade(int $uid, int $expectedLevel): bool
{
    $costs=house_costs($expectedLevel);
    if ($costs===null) return false;
    return db_tx(function () use ($uid, $expectedLevel, $costs) {
        $user=db_row('SELECT `level`,`house`,`nail`,`board`,`brick`,`voilok` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || (int)$user['level'] < 45 || (int)$user['house'] !== $expectedLevel) return false;
        $sets=['`house` = ?']; $params=[$expectedLevel+1]; $where=[]; $values=[];
        foreach ($costs as $column=>$cost) {
            $value=wallet_decimal_string((string)$user[$column]);
            if (str_contains($value,'.')) throw new \RuntimeException('Недопустимая точность стройматериалов');
            $numeric="CAST(CASE WHEN CAST(`$column` AS CHAR) = '' THEN '0' ELSE CAST(`$column` AS CHAR) END AS DECIMAL(65,0))";
            $sets[]="`$column` = $numeric - ?"; $params[]=$cost;
            $where[]="$numeric >= ?"; $values[]=$cost;
        }
        $params[]=$uid; array_push($params,...$values);
        $n=db_exec('UPDATE `kolhoz_user` SET '.implode(', ',$sets).' WHERE `id` = ? AND '.implode(' AND ',$where), $params);
        if ($n < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось улучшить дом');
        return $n === 1;
    });
}
