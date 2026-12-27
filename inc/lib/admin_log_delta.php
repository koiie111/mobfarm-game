<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_audit.php';
require_once __DIR__ . '/sale_decimal.php';

/** Разность новых и прежних значений журнала без потери десятичных разрядов. */
function admin_log_delta(string $before, string $after): ?string
{
    $before=admin_decimal_normalize($before); $after=admin_decimal_normalize($after);
    if ($before===null || $after===null) return null;
    $parts=[]; $scale=0;
    foreach ([$before,$after] as $value) {
        $negative=str_starts_with($value,'-');
        [$whole,$fraction]=array_pad(explode('.',ltrim($value,'-'),2),2,'');
        $parts[]=[$negative,$whole,$fraction]; $scale=max($scale,strlen($fraction));
    }
    $a=sale_integer_normalize($parts[0][1].str_pad($parts[0][2],$scale,'0'));
    $b=sale_integer_normalize($parts[1][1].str_pad($parts[1][2],$scale,'0'));
    if ($parts[0][0]!==$parts[1][0]) {
        $digits=sale_integer_add($a,$b); $negative=$parts[1][0];
    } else {
        $cmp=sale_integer_compare($b,$a);
        $digits=$cmp>=0 ? sale_integer_subtract($b,$a) : sale_integer_subtract($a,$b);
        $negative=($cmp<0) !== $parts[1][0];
    }
    if ($scale>0) {
        $digits=str_pad($digits,$scale+1,'0',STR_PAD_LEFT);
        $digits=substr($digits,0,-$scale).'.'.substr($digits,-$scale);
        $digits=rtrim(rtrim($digits,'0'),'.');
    }
    return $negative && $digits!=='0' ? '-'.$digits : $digits;
}
