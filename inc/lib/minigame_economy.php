<?php
declare(strict_types=1);
function minigame_has_ruby(string $balance): bool
{
    try { $value=wallet_decimal_string($balance); } catch (\InvalidArgumentException $e) { return false; }
    if (str_starts_with($value,'-')) return false;
    return explode('.',$value)[0] !== '0';
}
function minigame_ammo_adjust(int $uid, string $column, int $delta): void
{
    if (!in_array($column,['puly','pulym','cherv'],true)) throw new \InvalidArgumentException('Неизвестный ресурс игры');
    if ($delta===0) return;
    $value=db_val("SELECT `$column` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
    if ($value===null) throw new \RuntimeException('Не удалось прочитать ресурс игры');
    $value=wallet_decimal_string((string)$value);
    if (str_starts_with($value,'-') || str_contains($value,'.')) throw new \RuntimeException('Недопустимый ресурс игры');
    $amount=abs($delta); $max=str_repeat('9',65);
    $bound=$delta>0 ? 'CAST(? AS DECIMAL(65,0)) <= CAST(? AS DECIMAL(65,0)) - CAST(? AS DECIMAL(65,0))' : 'CAST(? AS DECIMAL(65,0)) >= CAST(? AS DECIMAL(65,0))';
    $params=[$value,$delta,$uid,$value];
    if ($delta>0) array_push($params,$max,$amount); else $params[]=$amount;
    $n=db_exec("UPDATE `kolhoz_user` SET `$column` = CAST(? AS DECIMAL(65,0)) + CAST(? AS DECIMAL(65,0)) WHERE `id` = ? AND $bound",$params);
    if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось сохранить ресурс игры');
}
function minigame_apply(int $uid, string $column, int $rubyDelta, int $ammoDelta): void
{
    if ($rubyDelta>0) wallet_add($uid,'rubies',$rubyDelta);
    elseif ($rubyDelta<0 && !wallet_spend($uid,'rubies',-$rubyDelta)) throw new \RuntimeException('Недостаточно рубинов');
    minigame_ammo_adjust($uid,$column,$ammoDelta);
}
