<?php
declare(strict_types=1);

/** Нормализует неотрицательное десятичное значение без преобразования через float.
 * @return array{string,int} Цифры и число десятичных знаков.
 */
function sale_decimal_parts(string $value): array
{
    $value=wallet_decimal_string($value);
    if (str_starts_with($value,'-')) throw new InvalidArgumentException('Отрицательное значение продажи');
    $parts=explode('.',$value,2);
    $fraction=$parts[1] ?? '';
    if (strlen($parts[0])>65 || strlen($fraction)>6) throw new RuntimeException('Недопустимая точность продажи');
    return [sale_integer_normalize($parts[0].$fraction),strlen($fraction)];
}

function sale_integer_normalize(string $digits): string
{
    if ($digits==='' || !ctype_digit($digits)) throw new InvalidArgumentException('Недопустимое целое');
    return ltrim($digits,'0') ?: '0';
}

function sale_integer_compare(string $a, string $b): int
{
    $a=sale_integer_normalize($a); $b=sale_integer_normalize($b);
    return strlen($a)<=>strlen($b) ?: strcmp($a,$b)<=>0;
}

function sale_integer_add(string $a, string $b): string
{
    $a=strrev(sale_integer_normalize($a)); $b=strrev(sale_integer_normalize($b));
    $carry=0; $out=''; $length=max(strlen($a),strlen($b));
    for ($i=0;$i<$length;$i++) {
        $n=(int)($a[$i] ?? '0')+(int)($b[$i] ?? '0')+$carry;
        $out.=(string)($n%10); $carry=intdiv($n,10);
    }
    if ($carry) $out.=(string)$carry;
    return sale_integer_normalize(strrev($out));
}

/** a >= b. */
function sale_integer_subtract(string $a, string $b): string
{
    if (sale_integer_compare($a,$b)<0) throw new InvalidArgumentException('Отрицательная разность');
    $a=strrev(sale_integer_normalize($a)); $b=strrev(sale_integer_normalize($b));
    $borrow=0; $out='';
    for ($i=0;$i<strlen($a);$i++) {
        $n=(int)$a[$i]-(int)($b[$i] ?? '0')-$borrow;
        $borrow=$n<0 ? 1 : 0; $out.=(string)($n+10*$borrow);
    }
    return sale_integer_normalize(strrev($out));
}

function sale_integer_multiply(string $a, string $b): string
{
    $a=strrev(sale_integer_normalize($a)); $b=strrev(sale_integer_normalize($b));
    $out=array_fill(0,strlen($a)+strlen($b)+1,0);
    for ($i=0;$i<strlen($a);$i++) for ($j=0;$j<strlen($b);$j++) $out[$i+$j]+=(int)$a[$i]*(int)$b[$j];
    for ($i=0;$i<count($out)-1;$i++) { $out[$i+1]+=intdiv($out[$i],10); $out[$i]%=10; }
    return sale_integer_normalize(implode('',array_reverse($out)));
}

function sale_integer_divide(string $numerator, string $denominator): string
{
    $numerator=sale_integer_normalize($numerator); $denominator=sale_integer_normalize($denominator);
    if ($denominator==='0') throw new InvalidArgumentException('Деление на ноль');
    $remainder='0'; $result='';
    foreach (str_split($numerator) as $digit) {
        $remainder=sale_integer_normalize($remainder.$digit); $quotient=0;
        while (sale_integer_compare($remainder,$denominator)>=0) {
            $remainder=sale_integer_subtract($remainder,$denominator); $quotient++;
        }
        $result.=(string)$quotient;
    }
    return sale_integer_normalize($result);
}

/** Точный FLOOR(a*b/c); неотрицательные десятичные строки, до 65 целых и 6 дробных разрядов. */
function sale_floor_ratio(string $a, string $b, string $c, int $multiplier=1): string
{
    if ($multiplier<1 || $multiplier>2) throw new InvalidArgumentException('Недопустимый множитель продажи');
    [$ad,$as]=sale_decimal_parts($a); [$bd,$bs]=sale_decimal_parts($b); [$cd,$cs]=sale_decimal_parts($c);
    if ($cd==='0') throw new InvalidArgumentException('Деление на ноль');
    $numerator=sale_integer_multiply(sale_integer_multiply($ad,$bd),(string)$multiplier); $shift=$cs-$as-$bs;
    if ($shift>0) $numerator.=str_repeat('0',$shift);
    elseif ($shift<0) $cd.=str_repeat('0',-$shift);
    $result=sale_integer_divide($numerator,$cd);
    if (strlen($result)>65) throw new RuntimeException('Сумма продажи слишком велика');
    return $result;
}
