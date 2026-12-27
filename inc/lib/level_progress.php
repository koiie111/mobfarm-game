<?php
declare(strict_types=1);
require_once __DIR__.'/wallet.php';
require_once __DIR__.'/sale_decimal.php';

/** Доля уровня в диапазоне 0–100%, с округлением до 10 знаков после запятой. */
function level_progress(int|float|string $current, int|float|string $maximum): string
{
    $normalize=static function (int|float|string $value): string {
        return wallet_decimal_string(is_float($value) ? sprintf('%.6F',$value) : (string)$value);
    };
    $current=$normalize($current); $maximum=$normalize($maximum);
    if (str_starts_with($current,'-') || $current==='0' || str_starts_with($maximum,'-') || $maximum==='0') return '0.0000000000';
    [$a,$as]=sale_decimal_parts($current); [$b,$bs]=sale_decimal_parts($maximum);
    $a.=str_repeat('0',$bs); $b.=str_repeat('0',$as);
    if (sale_integer_compare($a,$b)>=0) return '100.0000000000';
    // Один дополнительный знак для округления половины вверх.
    $quotient=sale_integer_divide($a.str_repeat('0',13),$b);
    $quotient=str_pad($quotient,2,'0',STR_PAD_LEFT);
    $round=(int)substr($quotient,-1); $digits=substr($quotient,0,-1);
    if ($round>=5) $digits=sale_integer_add($digits,'1');
    $digits=str_pad($digits,11,'0',STR_PAD_LEFT);
    return substr($digits,0,-10).'.'.substr($digits,-10);
}
