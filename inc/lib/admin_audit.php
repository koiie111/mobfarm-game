<?php
declare(strict_types=1);

// Число как обычная десятичная строка без потери точности; null — неподдерживаемое значение.
function admin_decimal_normalize(string $value): ?string
{
    if ($value === '') return '0';
    if (!preg_match('/\A([+-]?)(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?\z/D', $value, $parts)) return null;
    $exponentText=$parts[4] ?? '0';
    if (strlen(ltrim($exponentText, '+-0')) > 2) return null;
    $exponent=(int)$exponentText;
    if (abs($exponent)>100) return null;
    $digits=$parts[2].($parts[3] ?? '');
    $point=strlen($parts[2])+$exponent;
    if ($point<=0) $number='0.'.str_repeat('0', -$point).$digits;
    elseif ($point>=strlen($digits)) $number=$digits.str_repeat('0', $point-strlen($digits));
    else $number=substr($digits, 0, $point).'.'.substr($digits, $point);
    [$whole, $fraction]=array_pad(explode('.', $number, 2), 2, '');
    $whole=ltrim($whole, '0');
    if ($whole==='') $whole='0';
    $fraction=rtrim($fraction, '0');
    $number=$whole.($fraction!=='' ? '.'.$fraction : '');
    if ($parts[1]==='-' && $number!=='0') $number='-'.$number;
    if (strlen($number)>80 || strlen($fraction)>30) return null;
    return $number;
}

// Целое, которое точно помещается в PHP int; некорректный ввод отклоняется.
function admin_int_exact(string $value): ?int
{
    $number=admin_decimal_normalize($value);
    if ($number===null || str_contains($number, '.')) return null;
    $negative=str_starts_with($number, '-');
    $digits=$negative ? substr($number, 1) : $number;
    $limit=$negative ? substr((string)PHP_INT_MIN, 1) : (string)PHP_INT_MAX;
    if (strlen($digits)>strlen($limit) || (strlen($digits)===strlen($limit) && strcmp($digits, $limit)>0)) return null;
    return (int)$number;
}

// Изменение ресурса и запись журнала выполняются в одной транзакции.
function admin_resource_change(int $actor, string $target, int $id, string $resource, mixed $amount, bool $add = false): bool
{
    $tables = ['user' => 'kolhoz_user', 'collective' => 'kolhoz_collective'];
    $columns = ['money', 'rubies', 'zkl', 'euro', 'rating', 'level', 'crystal', 'karta', 'labs', 'klyuch_1', 'sunduk_1'];
    if (!isset($tables[$target]) || !in_array($resource, $columns, true)) {
        throw new InvalidArgumentException('Неизвестный ресурс');
    }
    if ((!is_int($amount) && !is_string($amount)) || (string)$amount === '') return false;
    $amount=admin_decimal_normalize((string)$amount);
    if ($amount===null || str_contains($amount, '.')) return false;
    $table = $tables[$target];
    $type = ($target === 'collective' ? 'c_' : '') . $resource . '_log';
    return db_tx(static function () use ($actor, $id, $resource, $amount, $add, $table, $type): bool {
        global $db;
        $beforeLimit=db_val("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mod_log' AND COLUMN_NAME = 'one_value'");
        $afterLimit=db_val("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_mod_log' AND COLUMN_NAME = 'two_value'");
        if ($beforeLimit===null || $afterLimit===null || mysqli_warning_count($db)>0) return false;
        $result=$id > 0
            ? db_run("SELECT `id`, `$resource` FROM `$table` WHERE `id` = ? FOR UPDATE", [$id])
            : db_run("SELECT `id`, `$resource` FROM `$table` FOR UPDATE");
        if (!($result instanceof mysqli_result) || mysqli_warning_count($db)>0) return false;
        $rows=mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
        if ($id > 0 && !$rows) return false;
        foreach ($rows as $row) {
            $before=(string)$row[$resource];
            if (strlen($before)>(int)$beforeLimit) return false;
            if ($add) {
                $normalized=admin_decimal_normalize($before);
                if ($normalized===null) return false;
                $point=strpos($normalized, '.');
                $scale=$point===false ? 0 : strlen($normalized)-$point-1;
                $sum="CAST(CAST(? AS DECIMAL(65,$scale)) + CAST(? AS DECIMAL(65,$scale)) AS CHAR)";
                if ($scale>0) $sum="TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM $sum))";
                $sql="UPDATE `$table` SET `$resource` = $sum WHERE `id` = ?";
                $changed=db_exec($sql, [$normalized, $amount, (int)$row['id']]);
            } else {
                $changed=db_exec("UPDATE `$table` SET `$resource` = ? WHERE `id` = ?", [$amount, (int)$row['id']]);
            }
            if ($changed<0 || mysqli_warning_count($db)>0) return false;
            $after=db_val("SELECT `$resource` FROM `$table` WHERE `id` = ?", [(int)$row['id']]);
            if ($after===null || mysqli_warning_count($db)>0 || strlen((string)$after)>(int)$afterLimit) return false;
            if ($before===(string)$after) continue;
            if (db_exec('INSERT INTO `admin_mod_log` (`id_user`, `id_komu`, `type`, `one_value`, `two_value`, `time`) VALUES (?, ?, ?, ?, ?, ?)',
                [$actor, (int)$row['id'], $type, $before, (string)$after, time()]) !== 1 || mysqli_warning_count($db)>0) return false;
        }
        return true;
    });
}
