<?php
// Сравнение значений не зависит от VARCHAR или фиксированного scale DECIMAL.
// Только удаление незначащих дробных нулей: без float и потери целых разрядов.
function test_amount(mixed $value): string
{
    $text=(string)$value;
    if (preg_match('/^-?[0-9]+\.[0-9]+$/D', $text)) {
        $text=rtrim(rtrim($text, '0'), '.');
    }
    return $text;
}
