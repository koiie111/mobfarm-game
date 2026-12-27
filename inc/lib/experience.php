<?php
declare(strict_types=1);
require_once __DIR__ . '/wallet.php';
require_once __DIR__ . '/sale_decimal.php';

/**
 * Прибавки задаются в процентах от одной базы; календарь применяется после суммы.
 * Только числовые значения в безопасном диапазоне float; точные строковые награды
 * должны оставаться в отдельном DECIMAL-пути, без приведения к float.
 * @param list<int|float> $percentages
 */
function experience_compose(float $base, array $percentages, bool $doubleDay): float
{
    if (!is_finite($base) || abs($base) >= 9007199254740992) throw new \RangeException('Опыт вне безопасного диапазона');
    $total=$base;
    foreach ($percentages as $percentage) $total += $base * $percentage / 100;
    $total=$doubleDay ? $total * 2 : $total;
    if (!is_finite($total) || abs($total) >= 9007199254740992) throw new \RangeException('Опыт вне безопасного диапазона');
    return $total;
}

/** @param array<string,mixed> $effects */
function experience_work(float $base, array $effects, string $equipment, bool $windmill): float
{
    $bee = isset($effects['shmel_act']) ? 2 : 1;
    $bonuses = [
        isset($effects['hp_act']) ? (float)($effects['hp_ps'] ?? 0) * $bee : 0,
        isset($effects['mc_hp_act']) ? (float)($effects['mc_hp_ps'] ?? 0) : 0,
        isset($effects['sc_act']) ? 100 : 0,
        $windmill && isset($effects['vtr_act']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        (float)($effects[$equipment] ?? 0) * $bee,
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['lib_act']) ? 50 : 0,
    ];
    return experience_compose($base, $bonuses, isset($effects['dexp']));
}

/** Преобразует число в целые миллионные без потери разрядов. */
function experience_units(int|float|string $value): string
{
    if (is_float($value)) {
        if (!is_finite($value)) throw new InvalidArgumentException('Нечисловой опыт');
        $value=sprintf('%.6F', $value);
    }
    $value=wallet_decimal_string((string)$value);
    $negative=str_starts_with($value, '-');
    $parts=explode('.', ltrim($value, '-'), 2);
    $units=sale_integer_normalize($parts[0].str_pad($parts[1] ?? '', 6, '0'));
    return $negative && $units!=='0' ? '-'.$units : $units;
}

/** @param string $units Целое число миллионных. */
function experience_from_units(string $units): string
{
    $negative=str_starts_with($units, '-');
    $digits=str_pad(ltrim($units, '-'), 7, '0', STR_PAD_LEFT);
    $value=substr($digits,0,-6).'.'.substr($digits,-6);
    return wallet_decimal_string(($negative ? '-' : '').$value);
}

/** Точная сумма двух значений опыта в пределах DECIMAL(65,6). */
function experience_add(int|float|string $left, int|float|string $right): string
{
    $a=experience_units($left); $b=experience_units($right);
    $an=str_starts_with($a, '-'); $bn=str_starts_with($b, '-');
    $a=ltrim($a,'-'); $b=ltrim($b,'-');
    if ($an===$bn) $result=($an ? '-' : '').sale_integer_add($a,$b);
    else {
        $cmp=sale_integer_compare($a,$b);
        $result=$cmp>=0 ? ($an ? '-' : '').sale_integer_subtract($a,$b) : ($bn ? '-' : '').sale_integer_subtract($b,$a);
    }
    return experience_from_units($result);
}

/**
 * Множитель в стомиллионных долях. Один процент хранит шесть знаков
 * после запятой, поэтому до умножения на базу ничего не округляем.
 * @param list<int|float|string> $percentages
 */
function exp_multiplier(array $percentages, bool $doubleDay): string
{
    $factor='100';
    foreach ($percentages as $percentage) $factor=experience_add($factor,$percentage);
    $units=experience_units($factor);
    if (!$doubleDay) return $units;
    return (str_starts_with($units, '-') ? '-' : '').sale_integer_multiply(ltrim($units, '-'), '2');
}

/** База и надбавки складываются точно; результат округляется до миллионных.
 * @param list<int|float|string> $percentages
 */
function experience_compose_exact(int|float|string $base, array $percentages, bool $doubleDay): string
{
    $baseUnits=experience_units($base);
    $factorUnits=exp_multiplier($percentages,$doubleDay);
    $negative=str_starts_with($baseUnits,'-') !== str_starts_with($factorUnits,'-');
    $product=sale_integer_multiply(ltrim($baseUnits,'-'),ltrim($factorUnits,'-'));
    $units=sale_integer_divide(sale_integer_add($product,'50000000'),'100000000');
    return experience_from_units(($negative && $units!=='0' ? '-' : '').$units);
}

/** Точное умножение опыта на неотрицательное число одинаковых действий. */
function experience_multiply(int|float|string $value, int $count): string
{
    if ($count<0) throw new InvalidArgumentException('Отрицательное число действий');
    $units=experience_units($value);
    $negative=str_starts_with($units,'-');
    $product=sale_integer_multiply(ltrim($units,'-'),(string)$count);
    return experience_from_units(($negative && $product!=='0' ? '-' : '').$product);
}

/** Точное произведение двух десятичных значений с округлением до миллионных. */
function experience_product(int|float|string $left, int|float|string $right): string
{
    $a=experience_units($left); $b=experience_units($right);
    $negative=str_starts_with($a,'-') !== str_starts_with($b,'-');
    $product=sale_integer_multiply(ltrim($a,'-'),ltrim($b,'-'));
    $units=sale_integer_divide(sale_integer_add($product,'500000'),'1000000');
    return experience_from_units(($negative && $units!=='0' ? '-' : '').$units);
}

/** @param array<string,mixed> $effects */
function experience_work_exact(int|float|string $base, array $effects, string $equipment, bool $windmill): string
{
    $bee=isset($effects['shmel_act']) ? 2 : 1;
    return experience_compose_exact($base, [
        isset($effects['hp_act']) ? experience_multiply($effects['hp_ps'] ?? 0,$bee) : 0,
        isset($effects['mc_hp_act']) ? ($effects['mc_hp_ps'] ?? 0) : 0,
        isset($effects['sc_act']) ? 100 : 0,
        $windmill && isset($effects['vtr_act']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        experience_multiply($effects[$equipment] ?? 0,$bee),
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['lib_act']) ? 50 : 0,
    ], isset($effects['dexp']));
}

/** Целая часть с округлением вниз для отображения каталога. */
function experience_floor(int|float|string $value): string
{
    $units=experience_units($value);
    $negative=str_starts_with($units,'-');
    $digits=str_pad(ltrim($units,'-'),7,'0',STR_PAD_LEFT);
    $integer=sale_integer_normalize(substr($digits,0,-6));
    $fraction=substr($digits,-6);
    if ($negative && $fraction!=='000000') $integer=sale_integer_add($integer,'1');
    return $negative && $integer!=='0' ? '-'.$integer : $integer;
}

/** Общие усилители применяются к каждому источнику личного опыта.
 * @param array<string,mixed> $effects
 * @param list<int|float|string> $extra
 */
function experience_universal(int|float|string $base, array $effects, bool $doubleDay, array $extra=[]): string
{
    return experience_compose_exact($base, array_merge([
        isset($effects['sc_act']) ? 100 : 0,
        isset($effects['vtr_act']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['lib_act']) ? 50 : 0,
    ],$extra), $doubleDay);
}
