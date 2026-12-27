<?php
declare(strict_types=1);

require_once __DIR__.'/wallet.php';
require_once __DIR__.'/sale_decimal.php';

/** Забирает только актуальное уведомление; деньги уже начислены другим обработчиком. */
function pending_income_take(int $uid): ?string
{
    if ($uid <= 0) throw new InvalidArgumentException('Некорректный игрок');
    return db_tx(static function () use ($uid): ?string {
        $row=db_row('SELECT `umoney` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if ($row === null || $row['umoney'] === null) return null;
        $amount=wallet_decimal_string((string)$row['umoney']);
        if ($amount === '0') return null;
        if (db_exec('UPDATE `kolhoz_user` SET `umoney` = 0 WHERE `id` = ?', [$uid]) !== 1) {
            throw new RuntimeException('Не удалось забрать уведомление о доходе');
        }
        return $amount;
    });
}

/** FLOOR десятичной строки без потери старших разрядов. */
function pending_income_floor(int|float|string $amount): string
{
    if (is_float($amount)) return sprintf('%.0F',floor($amount));
    $value=wallet_decimal_string((string)$amount);
    $negative=str_starts_with($value, '-');
    $parts=explode('.', $negative ? substr($value, 1) : $value, 2);
    $whole=$parts[0];
    if ($negative && isset($parts[1])) $whole=sale_integer_add($whole, '1');
    return $negative ? '-'.$whole : $whole;
}

/** FLOOR(amount * rate / 100), точный для строк и целых. */
function pending_income_tax(int|float|string $amount, int|float|string $rate): string
{
    if (is_float($amount) || is_float($rate)) return sprintf('%.0F',floor(($amount / 100) * $rate));
    $value=wallet_decimal_string((string)$amount);
    $negative=str_starts_with($value, '-');
    [$digits,$scale]=sale_decimal_parts($negative ? substr($value, 1) : $value);
    [$rateDigits,$rateScale]=sale_decimal_parts((string)$rate);
    $digits=sale_integer_multiply($digits,$rateDigits);
    $places=$scale+$rateScale+2;
    $digits=str_pad($digits,$places+1,'0',STR_PAD_LEFT);
    $whole=sale_integer_normalize(substr($digits,0,-$places));
    $fraction=substr($digits,-$places);
    if ($negative && trim($fraction,'0')!=='') $whole=sale_integer_add($whole,'1');
    return $negative && $whole !== '0' ? '-'.$whole : $whole;
}
