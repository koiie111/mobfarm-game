<?php
declare(strict_types=1);

// Сохраняем письма в течение 365 полных суток; точная граница остаётся в почте.
function mail_purge_expired(mysqli $db, int $now, int $days = 365): int
{
    if ($days < 1 || $days > intdiv(PHP_INT_MAX, 86400)) throw new InvalidArgumentException('Некорректный срок хранения почты');
    $retention = $days * 86400;
    if ($now < $retention) throw new InvalidArgumentException('Некорректное время очистки почты');
    $result = $db->execute_query('DELETE FROM kolhoz_mail WHERE `time` < ?', [$now - $retention]);
    if ($result !== true) throw new RuntimeException('Не удалось очистить старую почту');
    return $db->affected_rows;
}
