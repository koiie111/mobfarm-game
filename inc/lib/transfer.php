<?php
declare(strict_types=1);

// До миграции money может содержать дробь или научную запись. Не округляем её до шести знаков.
function transfer_money_fits(string $value): bool
{
    if ($value === '') return true;
    if (!preg_match('/^[+-]?(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $parts)) return false;
    $fraction=$parts[2] ?? '';
    $exponentText=$parts[3] ?? '0';
    if (strlen(ltrim($exponentText, '+-0')) > 3) return false;
    $scale=strlen($fraction)-(int)$exponentText;
    $digits=$parts[1].$fraction;
    if ($scale > 6 && preg_match('/[1-9]/', substr($digits, -min(strlen($digits), $scale-6)))) return false;
    return true;
}

// Изменяет money с точностью до шести знаков и сверяет записанный результат с расчётом.
function transfer_money_change(int $uid, int $amount, bool $debit): bool
{
    $raw=db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    if ($raw === null || !transfer_money_fits((string)$raw)) throw new RuntimeException('Баланс монет нельзя точно представить');
    $balance="CAST(CASE WHEN CAST(`money` AS CHAR) = '' THEN '0' ELSE CAST(`money` AS CHAR) END AS DECIMAL(65,6))";
    $delta=$debit ? '(CAST(? AS DECIMAL(65,6)) * 11 / 10)' : 'CAST(? AS DECIMAL(65,6))';
    $operation=$debit ? '-' : '+';
    $expected=db_val("SELECT CAST($balance $operation $delta AS CHAR) FROM `kolhoz_user` WHERE `id` = ?", [$amount, $uid]);
    if ($expected === null || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно рассчитать монеты');
    $where=$debit ? " AND $balance >= $delta" : '';
    $params=$debit ? [$amount, $uid, $amount] : [$amount, $uid];
    $changed=db_exec("UPDATE `kolhoz_user` SET `money` = TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST($balance $operation $delta AS CHAR))) WHERE `id` = ?$where", $params);
    if ($changed < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно изменить монеты');
    if ($changed !== 1) return false;
    $matches=db_val('SELECT CAST(`money` AS DECIMAL(65,6)) = CAST(? AS DECIMAL(65,6)) FROM `kolhoz_user` WHERE `id` = ?', [$expected, $uid]);
    if ((int)$matches !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Тип столбца не сохраняет сумму монет');
    return true;
}

// Списывает у отправителя, начисляет получателю и сохраняет оба письма в одной транзакции.
/**
 * @param array<mixed> $recipient
 * @param array<mixed> $sender
 */
function transfer_currency(array $sender, array $recipient, string $currency, int $amount, int $time, ?callable $authorize = null): bool
{
    if (!in_array($currency, ['money', 'rubies', 'zkl', 'euro'], true) || $amount <= 0) {
        throw new InvalidArgumentException('Некорректная передача');
    }
    $from=(int)$sender['id'];
    $to=(int)$recipient['id'];
    if ($from <= 0 || $to <= 0 || $from === $to) return false;
    $unit=['money'=>'мон.', 'rubies'=>'руб.', 'zkl'=>'ключей', 'euro'=>'евро'][$currency];
    $incoming=$sender['nick'].' прислал'.($sender['pol']==0?'a':'').' вам '.$amount.' '.$unit;
    $outgoing='Вы переслали '.$amount.' '.$unit.' фермеру '.$recipient['nick'];
    $transferred=db_tx(function () use ($from, $to, $currency, $amount, $time, $incoming, $outgoing, $authorize) {
        $ids=[$from, $to]; sort($ids, SORT_NUMERIC);
        $rows=db_all('SELECT `id` FROM `kolhoz_user` WHERE `id` IN (?, ?) ORDER BY `id` FOR UPDATE', $ids);
        if (count($rows) !== 2) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($currency === 'money') {
            // Для монет прежняя комиссия — 10%, включая дробные десятые.
            if (!transfer_money_change($from, $amount, true)) return false;
            if (!transfer_money_change($to, $amount, false)) throw new RuntimeException('Не удалось начислить монеты');
        } elseif (!wallet_spend($from, $currency, $amount)) {
            return false;
        } else {
            wallet_add($to, $currency, $amount);
        }
        if (db_exec('INSERT INTO `kolhoz_mail` SET `id_user` = ?, `id_kont` = 0, `msg` = ?, `time` = ?, `type` = ?', [$to, $incoming, $time, 'to']) !== 1) throw new RuntimeException('Не удалось записать уведомление получателю');
        if (db_exec('INSERT INTO `kolhoz_mail` SET `id_user` = ?, `id_kont` = 0, `msg` = ?, `time` = ?, `type` = ?, `read` = \'1\'', [$from, $outgoing, $time, 'at']) !== 1) throw new RuntimeException('Не удалось записать уведомление отправителю');
        return true;
    });
    if ($transferred) wallet_sync_snapshot($from, $currency);
    return $transferred;
}
