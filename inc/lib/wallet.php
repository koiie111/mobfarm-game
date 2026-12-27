<?php
declare(strict_types=1);

// Атомарные операции с балансом (ECO-01, CONVENTIONS §3).
// Баланс никогда не пишется из PHP-снимка: только `SET cur = cur ± ?` в самом UPDATE.
// Целые остатки обрабатываются через DECIMAL(65,0), дробные — через DECIMAL(65,6):
// '', '0' и '1.0E+15' читаются как числа, результат пишется обычными цифрами без экспоненты.
// Зависит от db_exec / db_val (inc/db.php). Только функции, без побочных эффектов при подключении.

// Белые списки колонок: имя колонки в SQL подставляется только из них.
const WALLET_USER_CURRENCIES = ['money', 'rubies', 'euro', 'zkl', 'almaz', 'rating', 'zont'];
const WALLET_COLLECTIVE_CURRENCIES = ['money', 'rubies', 'rating', 'rating_gos'];

/**
 * @param list<string> $allowed
 */
function wallet_check_cur(string $cur, array $allowed): string
{
    if (!in_array($cur, $allowed, true)) {
        throw new InvalidArgumentException('Неизвестная валюта: ' . $cur);
    }
    return $cur;
}

function wallet_check_amount(mixed $amount): int|string
{
    if ((!is_int($amount) && !is_string($amount)) || !preg_match('/^[1-9][0-9]{0,64}$/D', (string)$amount)) {
        throw new InvalidArgumentException('Сумма должна быть положительным целым числом до 65 цифр');
    }
    return $amount;
}

// Определяем, нужен ли дробный DECIMAL, не преобразуя баланс через float.
function wallet_fractional_balance(string $value, int|string $amount): bool
{
    if ($value === '') return false;
    if (!preg_match('/^[+-]?(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $m)) {
        throw new RuntimeException('Недопустимый формат баланса');
    }
    $exponent = isset($m[3]) ? (int)$m[3] : 0;
    if (abs($exponent) > 1000) throw new RuntimeException('Недопустимый диапазон баланса');
    $digits = $m[1] . ($m[2] ?? '');
    $point = strlen($m[1]) + $exponent;
    $fraction = $point < 0 ? str_repeat('0', -$point) . $digits : substr($digits, $point);
    $fraction = rtrim($fraction, '0');
    if ($fraction === '') return false;
    $integer = $point <= 0 ? '' : substr($digits, 0, $point) . str_repeat('0', max(0, $point - strlen($digits)));
    if (strlen($fraction) > 6 || strlen(ltrim($integer, '0')) > 59 || strlen((string)$amount) > 59) {
        throw new RuntimeException('Недопустимая точность баланса');
    }
    return true;
}

// Атомарное списание. true — списано; false — не хватает средств (или нет такого игрока), ничего не изменилось.
function wallet_spend(int $uid, string $cur, mixed $amount): bool
{
    wallet_check_cur($cur, WALLET_USER_CURRENCIES);
    wallet_check_amount($amount);
    if (!wallet_spend_checked('kolhoz_user', $uid, $cur, $amount)) {
        return false;
    }
    wallet_sync_snapshot($uid, $cur);
    return true;
}

function wallet_spend_checked(string $table, int $id, string $cur, int|string $amount): bool
{
    return db_tx(function () use ($table, $id, $cur, $amount) {
        $query = db_run("SELECT `$cur` FROM `$table` WHERE `id` = ? FOR UPDATE", [$id]);
        if (!($query instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать баланс');
        $row = db_fetch_assoc($query);
        if (!$row) return false;
        $fractional = wallet_fractional_balance((string)$row[$cur], $amount);
        $type = $fractional ? 'DECIMAL(65,6)' : 'DECIMAL(65,0)';
        $balance = "CAST(CASE WHEN CAST(`$cur` AS CHAR) = '' THEN '0' ELSE CAST(`$cur` AS CHAR) END AS $type)";
        $result = "$balance - CAST(? AS $type)";
        if ($fractional) $result = "TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST($result AS CHAR)))";
        $n = db_exec(
            "UPDATE `$table` SET `$cur` = $result "
            . "WHERE `id` = ? AND $balance >= CAST(? AS $type)",
            [$amount, $id, $amount]
        );
        if ($n < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) {
            throw new RuntimeException('Не удалось точно списать сумму');
        }
        return $n === 1;
    });
}

// Атомарное начисление. Для списания есть wallet_spend, отрицательные суммы — исключение.
function wallet_add(int $uid, string $cur, mixed $amount): void
{
    wallet_check_cur($cur, WALLET_USER_CURRENCIES);
    wallet_check_amount($amount);
    wallet_add_checked('kolhoz_user', $uid, $cur, $amount);
    wallet_sync_snapshot($uid, $cur);
}

// Не допускаем обрезки при переполнении DECIMAL или существующего BIGINT.
function wallet_add_checked(string $table, int $id, string $cur, int|string $amount): void
{
    db_tx(function () use ($table, $id, $cur, $amount) {
        $query = db_run("SELECT `$cur` FROM `$table` WHERE `id` = ? FOR UPDATE", [$id]);
        if (!($query instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать баланс');
        $row = db_fetch_assoc($query);
        if (!$row) throw new RuntimeException('Не удалось найти баланс');
        $fractional = wallet_fractional_balance((string)$row[$cur], $amount);
        $type = $fractional ? 'DECIMAL(65,6)' : 'DECIMAL(65,0)';
        $max = $fractional ? str_repeat('9', 59) . '.999999' : str_repeat('9', 65);
        $balance = "CAST(CASE WHEN CAST(`$cur` AS CHAR) = '' THEN '0' ELSE CAST(`$cur` AS CHAR) END AS $type)";
        $result = "$balance + CAST(? AS $type)";
        if ($fractional) $result = "TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST($result AS CHAR)))";
        $n = db_exec(
            "UPDATE `$table` SET `$cur` = $result "
            . "WHERE `id` = ? AND $balance <= CAST(? AS $type) - CAST(? AS $type)",
            [$amount, $id, $max, $amount]
        );
        if ($n !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) {
            throw new RuntimeException('Не удалось точно начислить сумму');
        }
        return true;
    });
}

// Нормализация без float: научная запись разворачивается в точное десятичное число.
function wallet_decimal_string(string $value): string
{
    $value = trim($value);
    if ($value === '') return '0';
    $value = preg_replace('/^([+-]?)\./', '${1}0.', $value);
    if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $m)) {
        throw new InvalidArgumentException('Нечисловая сумма');
    }
    $exponent = isset($m[4]) ? (int)$m[4] : 0;
    if (abs($exponent) > 1000) throw new RuntimeException('Недопустимый диапазон суммы');
    $digits = $m[2] . ($m[3] ?? '');
    $point = strlen($m[2]) + $exponent;
    $integer = $point <= 0 ? '0' : substr($digits, 0, $point) . str_repeat('0', max(0, $point - strlen($digits)));
    $fraction = $point < 0 ? str_repeat('0', -$point) . $digits : substr($digits, $point);
    $integer = ltrim($integer, '0');
    if ($integer === '') $integer = '0';
    $fraction = rtrim($fraction, '0');
    if (strlen($integer) > 65 || strlen($fraction) > 6 || ($fraction !== '' && strlen($integer) > 59)) {
        throw new RuntimeException('Недопустимая точность суммы');
    }
    $result = $integer . ($fraction === '' ? '' : '.' . $fraction);
    return $m[1] === '-' && $result !== '0' ? '-' . $result : $result;
}

// Безусловное атомарное изменение, включая отрицательные и дробные суммы.
// Малые значения возвращают прежний int/float, большие — точную строку.
function wallet_adjust(int $uid, string $cur, int|float|string|null $delta, int $sign = 1): int|float|string
{
    wallet_check_cur($cur, WALLET_USER_CURRENCIES);
    if ($delta === null || $delta === '') $delta = 0;
    if (is_float($delta)) {
        if (!is_finite($delta)) throw new InvalidArgumentException('Нечисловая сумма');
        $delta = sprintf('%.6F', $delta);
    }
    $amount = wallet_decimal_string((string)$delta);
    if ($sign < 0 && $amount !== '0') $amount = $amount[0] === '-' ? substr($amount, 1) : '-' . $amount;
    $value = db_tx(function () use ($uid, $cur, $amount) {
        $query = db_run("SELECT `$cur` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!($query instanceof mysqli_result)) throw new RuntimeException('Не удалось прочитать баланс');
        $row = db_fetch_assoc($query);
        if (!$row) return null;
        $balance = wallet_decimal_string((string)$row[$cur]);
        $fractional = str_contains($balance, '.') || str_contains($amount, '.');
        if ($fractional && (strlen(ltrim(explode('.', ltrim($balance, '-'))[0], '0')) > 59 || strlen(ltrim(explode('.', ltrim($amount, '-'))[0], '0')) > 59)) {
            throw new RuntimeException('Недопустимый диапазон дробного баланса');
        }
        $type = $fractional ? 'DECIMAL(65,6)' : 'DECIMAL(65,0)';
        $raw = db_val("SELECT CAST(CAST(? AS $type) + CAST(? AS $type) AS CHAR)", [$balance, $amount]);
        if ($raw === null || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно рассчитать баланс');
        $expected = wallet_decimal_string((string)$raw);
        if ($fractional && strlen(ltrim(explode('.', ltrim($expected, '-'))[0], '0')) > 59) throw new RuntimeException('Переполнение дробного баланса');
        $changed = db_exec("UPDATE `kolhoz_user` SET `$cur` = ? WHERE `id` = ?", [$expected, $uid]);
        if ($changed < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно изменить баланс');
        $stored = db_val("SELECT `$cur` FROM `kolhoz_user` WHERE `id` = ?", [$uid]);
        if ($stored === null || wallet_decimal_string((string)$stored) !== $expected || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Тип столбца не сохраняет баланс');
        return $expected;
    });
    if ($value === null) return 0;
    wallet_sync_snapshot($uid, $cur, $value);
    $integer = explode('.', ltrim($value, '-'))[0];
    $limit = '9007199254740992';
    if (strlen($integer) > strlen($limit) || (strlen($integer) === strlen($limit) && strcmp($integer, $limit) >= 0)) return $value;
    if (str_contains($value, '.') && wallet_decimal_string(sprintf('%.6F', (float)$value)) !== $value) return $value;
    return $value + 0;
}

// Перечитать балансы в снимке пользователя после операций (по умолчанию — глобальный $ku).
/**
 * @param array<mixed> $ku
 */
function wallet_refresh(array &$ku): void
{
    $uid = (int)($ku['id'] ?? 0);
    if ($uid <= 0) {
        return;
    }
    // только колонки, которые уже есть в снимке (zont есть не во всех схемах)
    $cols = array_values(array_intersect(WALLET_USER_CURRENCIES, array_keys($ku)));
    if (!$cols) {
        return;
    }
    $row = db_row('SELECT `' . implode('`, `', $cols) . '` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    if ($row === null) {
        return;
    }
    foreach ($row as $col => $value) {
        $ku[$col] = $value;
    }
}

// При откате внешней транзакции вернуть только затронутое поле того же снимка.
function wallet_snapshot_on_rollback(string $name, int $id, string $cur): void
{
    $exists = array_key_exists($cur, $GLOBALS[$name]);
    $previous = $exists ? $GLOBALS[$name][$cur] : null;
    db_tx_on_rollback(static function () use ($name, $id, $cur, $exists, $previous): void {
        if (!isset($GLOBALS[$name]) || !is_array($GLOBALS[$name]) || (int)($GLOBALS[$name]['id'] ?? 0) !== $id) return;
        if ($exists) $GLOBALS[$name][$cur] = $previous;
        else unset($GLOBALS[$name][$cur]);
    });
}

// Обновить одну колонку в глобальных снимках $ku / $ank, если они относятся к этому игроку,
// чтобы код ниже в том же запросе видел актуальное значение.
function wallet_sync_snapshot(int $uid, string $cur, mixed $value = null): void
{
    foreach (['ku', 'ank'] as $name) {
        if (isset($GLOBALS[$name]) && is_array($GLOBALS[$name]) && (int)($GLOBALS[$name]['id'] ?? 0) === $uid) {
            $value ??= db_val("SELECT `$cur` FROM `kolhoz_user` WHERE `id` = ?", [$uid]);
            if ($value !== null) {
                wallet_snapshot_on_rollback($name, $uid, $cur);
                $GLOBALS[$name][$cur] = $value;
            }
        }
    }
}

// ---- Касса колхоза (kolhoz_collective) ----

function ct_wallet_spend(int $ctid, string $cur, mixed $amount): bool
{
    wallet_check_cur($cur, WALLET_COLLECTIVE_CURRENCIES);
    wallet_check_amount($amount);
    if (!wallet_spend_checked('kolhoz_collective', $ctid, $cur, $amount)) {
        return false;
    }
    ct_wallet_sync_snapshot($ctid, $cur);
    return true;
}

function ct_wallet_add(int $ctid, string $cur, mixed $amount): void
{
    wallet_check_cur($cur, WALLET_COLLECTIVE_CURRENCIES);
    wallet_check_amount($amount);
    wallet_add_checked('kolhoz_collective', $ctid, $cur, $amount);
    ct_wallet_sync_snapshot($ctid, $cur);
}

// Глобальный снимок колхоза — $mc (строка kolhoz_collective текущего игрока).
function ct_wallet_sync_snapshot(int $ctid, string $cur): void
{
    if (isset($GLOBALS['mc']) && is_array($GLOBALS['mc']) && (int)($GLOBALS['mc']['id'] ?? 0) === $ctid) {
        $value = db_val("SELECT `$cur` FROM `kolhoz_collective` WHERE `id` = ?", [$ctid]);
        if ($value !== null) {
            wallet_snapshot_on_rollback('mc', $ctid, $cur);
            $GLOBALS['mc'][$cur] = $value;
        }
    }
}
