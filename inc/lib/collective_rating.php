<?php
declare(strict_types=1);

// Умножение на 1,6 по цифрам: баланс и начисление не проходят через float.
function collective_rating_delta(mixed $rating): string {
if ($rating === null || $rating === '') $rating=0;
if (is_float($rating)) {
    if (!is_finite($rating)) throw new InvalidArgumentException('Нечисловой опыт');
    $rating=sprintf('%.17F', $rating);
}
$value=trim((string)$rating);
$value=preg_replace('/^([+-]?)\./', '${1}0.', $value);
if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $matches)) throw new InvalidArgumentException('Нечисловой опыт');
$exponent=isset($matches[4]) ? (int)$matches[4] : 0;
if (abs($exponent)>256) throw new RuntimeException('Недопустимый диапазон опыта');
$negative=$matches[1]==='-';
$source=$matches[2].($matches[3] ?? '');
$point=strlen($matches[2])+$exponent;
$integer=$point<=0 ? '0' : substr($source,0,$point).str_repeat('0',max(0,$point-strlen($source)));
$fraction=$point<0 ? str_repeat('0',-$point).$source : substr($source,$point);
$integer=ltrim($integer,'0'); if ($integer==='') $integer='0';
$fraction=rtrim($fraction,'0');
if (strlen($integer)>65) throw new RuntimeException('Недопустимый диапазон опыта');
$scale=strlen($fraction)+1;
$digits=$integer.$fraction;
$carry=0; $product='';
for ($i=strlen($digits)-1; $i>=0; $i--) {
    $n=(int)$digits[$i]*16+$carry;
    $product=($n%10).$product; $carry=intdiv($n,10);
}
while ($carry>0) { $product=($carry%10).$product; $carry=intdiv($carry,10); }
$product=str_pad($product, $scale+1, '0', STR_PAD_LEFT);
$integer=ltrim(substr($product,0,-$scale),'0'); if ($integer==='') $integer='0';
$fraction=rtrim(substr($product,-$scale),'0');
$result=$integer.($fraction===''?'':'.'.$fraction);
return $negative && $result!=='0' ? '-'.$result : $result;
}

// Как MySQL при записи в целый/шестизначный столбец: половины от нуля.
function collective_rating_round(string $value, int $scale): string {
$negative=str_starts_with($value, '-');
$parts=explode('.',ltrim($value,'-')); $fraction=$parts[1] ?? '';
$kept=substr(str_pad($fraction,$scale,'0'),0,$scale);
$digits=$parts[0].$kept;
if (strlen($fraction)>$scale && $fraction[$scale]>='5') {
    $carry=1;
    for ($i=strlen($digits)-1; $i>=0 && $carry; $i--) {
        $n=(int)$digits[$i]+$carry; $digits[$i]=(string)($n%10); $carry=intdiv($n,10);
    }
    if ($carry) $digits='1'.$digits;
}
if ($scale) { $digits=str_pad($digits,$scale+1,'0',STR_PAD_LEFT); $digits=substr($digits,0,-$scale).'.'.substr($digits,-$scale); }
return wallet_decimal_string(($negative?'-':'').$digits);
}

function collective_rating_column(mysqli_result $result): int {
$field=mysqli_fetch_field_direct($result,0);
if (!$field || !in_array($field->type,[MYSQLI_TYPE_TINY,MYSQLI_TYPE_SHORT,MYSQLI_TYPE_LONG,MYSQLI_TYPE_INT24,MYSQLI_TYPE_LONGLONG,MYSQLI_TYPE_DECIMAL,MYSQLI_TYPE_NEWDECIMAL],true)) throw new RuntimeException('Недопустимый тип опыта колхоза');
return min(6,(int)$field->decimals);
}

function collective_rating_add(string $table, int $id, int $scale, string $delta): void {
if (!in_array($table, ['kolhoz_collective','kolhoz_collective_user'], true)) throw new InvalidArgumentException('Недопустимая таблица опыта колхоза');
$type=$scale===0 ? 'DECIMAL(65,0)' : 'DECIMAL(65,6)';
$max=$scale===0 ? str_repeat('9',65) : str_repeat('9',59).'.999999';
if ($scale && strlen(ltrim(explode('.',ltrim($delta,'-'))[0],'0'))>59) throw new RuntimeException('Переполнение опыта колхоза');
$negative=str_starts_with($delta,'-'); $amount=ltrim($delta,'-');
$bound=$negative ? "COALESCE(`rating`,0) >= -CAST(? AS $type) + CAST(? AS $type)" : "COALESCE(`rating`,0) <= CAST(? AS $type) - CAST(? AS $type)";
$n=db_exec("UPDATE `$table` SET `rating` = COALESCE(`rating`,0) + CAST(? AS $type) WHERE `id` = ? AND $bound", [$delta,$id,$max,$amount]);
if ($n < 0 || ($n===0 && $delta!=='0') || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось точно начислить опыт колхозу');
}

/** Начисляет опыт указанному игроку и его проверенному членству. */
function collective_rating_credit(mixed $rating, int $userId, int $collectiveId, int $memberId, int $time): bool {
$delta=collective_rating_delta($rating);
if ($delta === '0') return false;
return db_tx(function () use ($collectiveId, $memberId, $userId, $delta, $time) {
$ct=db_run('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$collectiveId]);
if (!($ct instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать опыт колхоза');
$ctScale=collective_rating_column($ct);
if (!db_fetch_assoc($ct)) return false;
$member=db_run('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = ? AND `id_user` = ? AND `id_collective` = ? FOR UPDATE', [$memberId,$userId,$collectiveId]);
if (!($member instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать опыт участника');
$memberScale=collective_rating_column($member);
if (!db_fetch_assoc($member)) return false;
$log=db_run('SELECT `count` FROM `kolhoz_collective_rating` LIMIT 0');
if (!($log instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать журнал опыта');
$logScale=collective_rating_column($log);
collective_rating_add('kolhoz_collective', $collectiveId, $ctScale, collective_rating_round($delta,$ctScale));
collective_rating_add('kolhoz_collective_user', $memberId, $memberScale, collective_rating_round($delta,$memberScale));
if(db_exec('INSERT INTO `kolhoz_collective_rating` SET `id_user` = ?, `id_collective` = ?, `count` = ?, `time` = ?', [$userId,$collectiveId,collective_rating_round($delta,$logScale),$time]) !== 1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось записать опыт колхоза');
return true;
});
}

/**
 * Начисляет опыт и поддерживает только переданные снимки до внешнего commit.
 * @param array<array-key, mixed>|null $collective
 * @param array<array-key, mixed>|null $member
 */
function collective_rating_credit_context(mixed $rating, int $userId, ?array &$collective, ?array &$member, int $time): void {
    if (!$collective || !$member) return;
    $collectiveId=(int)$collective['id'];
    $memberId=(int)$member['id'];
    if (!collective_rating_credit($rating,$userId,$collectiveId,$memberId,$time)) return;
    foreach ([['id'=>$collectiveId, 'table'=>'kolhoz_collective'], ['id'=>$memberId, 'table'=>'kolhoz_collective_user']] as $index=>$item) {
        if ($index===0) $snapshot =& $collective; else $snapshot =& $member;
        $hadRating=array_key_exists('rating',$snapshot);
        $previous=$snapshot['rating'] ?? null;
        db_tx_on_rollback(static function () use (&$snapshot,$item,$hadRating,$previous): void {
            if ((int)($snapshot['id'] ?? 0)!==$item['id']) return;
            if ($hadRating) $snapshot['rating']=$previous; else unset($snapshot['rating']);
        });
        $snapshot['rating']=db_val('SELECT `rating` FROM `'.$item['table'].'` WHERE `id` = ?',[$item['id']]);
        unset($snapshot);
    }
}
