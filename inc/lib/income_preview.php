<?php
declare(strict_types=1);

/** Представляет действующий float-расчёт дохода без научной записи. */
function income_preview_format(int|float $amount): string
{
    if (is_int($amount)) return (string)$amount;
    if (!is_finite((float)$amount)) return '0';
    $formatted=sprintf('%.6F',$amount);
    $formatted=rtrim(rtrim($formatted,'0'),'.');
    return $formatted==='-0' || $formatted==='' ? '0' : $formatted;
}
