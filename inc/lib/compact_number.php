<?php
declare(strict_types=1);

require_once __DIR__ . '/wallet.php';

/** Форматирование DECIMAL без преобразования в float. */
function compact_decimal(int|string $value): int|string
{
    $decimal = wallet_decimal_string((string)$value);
    $negative = str_starts_with($decimal, '-');
    $unsigned = $negative ? substr($decimal, 1) : $decimal;
    [$integer, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
    if (strlen($integer) <= 3) {
        return $fraction === '' ? (int)$decimal : $decimal;
    }

    $suffixes = [18 => 'e', 15 => 'p', 12 => 't', 9 => 'g', 6 => 'm', 3 => 'k'];
    foreach ($suffixes as $scale => $suffix) {
        if (strlen($integer) <= $scale) continue;
        $cut = strlen($integer) - $scale;
        $whole = substr($integer, 0, $cut);
        $remainder = substr($integer, $cut) . $fraction . '000';
        $hundredths = substr($remainder, 0, 2);
        if ($remainder[2] >= '5') {
            $digits = $whole . $hundredths;
            for ($i = strlen($digits) - 1; $i >= 0; --$i) {
                if ($digits[$i] !== '9') {
                    $digits[$i] = (string)((int)$digits[$i] + 1);
                    break;
                }
                $digits[$i] = '0';
            }
            if ($i < 0) $digits = '1' . $digits;
            $whole = substr($digits, 0, -2);
            $hundredths = substr($digits, -2);
        }
        $hundredths = rtrim($hundredths, '0');
        return ($negative ? '-' : '') . $whole . ($hundredths === '' ? '' : '.' . $hundredths) . $suffix;
    }
    throw new LogicException('Не удалось подобрать суффикс');
}
