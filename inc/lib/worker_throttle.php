<?php
declare(strict_types=1);

/** Положительный целый интервал в секундах; недопустимое значение отклоняется. */
function worker_tick_interval(mixed $configured): int
{
    if ($configured===null) return 1;
    if (!is_int($configured) && !is_string($configured)) throw new InvalidArgumentException('Invalid worker tick interval');
    $value=(string)$configured;
    if (!preg_match('/^[1-9][0-9]*$/D',$value) || strlen($value)>strlen((string)PHP_INT_MAX) || (strlen($value)===strlen((string)PHP_INT_MAX) && strcmp($value,(string)PHP_INT_MAX)>0)) throw new InvalidArgumentException('Invalid worker tick interval');
    $seconds=(int)$value;
    if ($seconds>intdiv(PHP_INT_MAX,1000000)) throw new InvalidArgumentException('Invalid worker tick interval');
    return $seconds;
}

/** Текущее Unix-время в целых микросекундах, без вычислений с float. */
function worker_tick_now_us(): int
{
    [$fraction,$seconds]=explode(' ',microtime(),2);
    $micros=$seconds.substr($fraction,2,6);
    if (strlen($micros)>strlen((string)PHP_INT_MAX) || (strlen($micros)===strlen((string)PHP_INT_MAX) && strcmp($micros,(string)PHP_INT_MAX)>0)) throw new RuntimeException('Worker tick clock overflow');
    return (int)$micros;
}

/** @param array<string,mixed> $user */
function worker_tick_has_work(array $user): bool
{
    foreach (['gardener','garden_time','trofim','trofim_time','workman','workman_time'] as $field) if ((int)($user[$field]??0)!==0) return true;
    return false;
}

/** Резервирует запуск в короткой транзакции до отдельных транзакций работников. */
function worker_tick_claim(int $userId, ?int $requestTime, int $interval): bool
{
    if ($userId<=0 || ($requestTime !== null && $requestTime<0) || $interval<1 || $interval>intdiv(PHP_INT_MAX,1000000)) throw new InvalidArgumentException('Invalid worker tick claim');
    $duration=$interval*1000000;
    return db_tx(static function () use ($userId,$requestTime,$duration): bool {
        $row=db_row('SELECT `worker_next_tick_us` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$userId]);
        if ($row===null) throw new RuntimeException('Worker tick user missing');
        $requestTime ??= worker_tick_now_us();
        if ($requestTime>PHP_INT_MAX-$duration) throw new InvalidArgumentException('Invalid worker tick claim');
        if ((int)$row['worker_next_tick_us']>$requestTime) return false;
        if (db_exec('UPDATE `kolhoz_user` SET `worker_next_tick_us` = ? WHERE `id` = ?',[$requestTime+$duration,$userId])!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Worker tick reservation failed');
        return true;
    });
}
