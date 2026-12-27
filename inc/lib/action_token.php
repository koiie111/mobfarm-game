<?php
declare(strict_types=1);

// Сессионные файлы PHP блокируются на время session_start() — session_write_close().
// Обработчик обязан проверить CSRF отдельно и не закрывать сессию до consume.
const ACTION_TOKEN_TTL = 600;
const ACTION_TOKEN_LIMIT = 64;
const ACTION_TOKEN_CLAIM_RETENTION = 86400;

function action_token_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || ini_get('session.save_handler') !== 'files') {
        throw new LogicException('Для одноразового действия нужна активная сессия с файловой блокировкой');
    }
}

function action_token_issue(int $uid, string $scope): string
{
    action_token_session();
    if ($uid <= 0 || $scope === '' || strlen($scope) > 128) {
        throw new InvalidArgumentException('Некорректный владелец или область действия');
    }
    $now = time();
    $tokens = $_SESSION['action_tokens'] ?? [];
    if (!is_array($tokens)) $tokens = [];
    foreach ($tokens as $key => $entry) {
        if (!is_array($entry) || !isset($entry['expires']) || !is_int($entry['expires']) || $entry['expires'] <= $now) unset($tokens[$key]);
    }
    while (count($tokens) >= ACTION_TOKEN_LIMIT) array_shift($tokens);
    $token = bin2hex(random_bytes(32));
    $tokens[$token] = ['uid' => $uid, 'scope' => $scope, 'expires' => $now + ACTION_TOKEN_TTL];
    $_SESSION['action_tokens'] = $tokens;
    return $token;
}

// Возвращает false и устанавливает 409; тело ответа и CSRF остаются обработчику.
function action_token_consume(int $uid, string $scope, mixed $token): bool
{
    action_token_session();
    if ($uid <= 0 || $scope === '' || strlen($scope) > 128 || !is_string($token)
        || !preg_match('/\A[0-9a-f]{64}\z/D', $token)) {
        http_response_code(409);
        return false;
    }
    $tokens = $_SESSION['action_tokens'] ?? null;
    $entry = is_array($tokens) ? ($tokens[$token] ?? null) : null;
    if (!is_array($entry) || ($entry['uid'] ?? null) !== $uid || ($entry['scope'] ?? null) !== $scope
        || !is_int($entry['expires'] ?? null) || $entry['expires'] <= time()) {
        http_response_code(409);
        return false;
    }
    unset($_SESSION['action_tokens'][$token]);
    return true;
}

/** Потребляет токен в транзакции и возвращает его при её откате. */
function action_token_consume_tx(int $uid, string $scope, mixed $token): bool
{
    action_token_session();
    $entry = is_string($token) && is_array($_SESSION['action_tokens'] ?? null)
        ? ($_SESSION['action_tokens'][$token] ?? null) : null;
    if (!action_token_consume($uid, $scope, $token)) return false;
    $restore = static function () use ($token, $entry): void {
        if (session_status() === PHP_SESSION_ACTIVE && is_string($token)
            && is_array($_SESSION['action_tokens'] ?? null) && !isset($_SESSION['action_tokens'][$token])) {
            $_SESSION['action_tokens'][$token] = $entry;
        }
    };
    if (!db_tx_on_rollback($restore)) {
        $restore();
        throw new LogicException('Одноразовое действие требует транзакцию');
    }
    $hash=hash('sha256',$token);
    try {
        $result=db_exec('INSERT INTO `kolhoz_action_claim` (`token_hash`,`user_id`,`scope`,`expires`) VALUES (UNHEX(?),?,?,?)', [$hash,$uid,$scope,$entry['expires']]);
    } catch (mysqli_sql_exception|RuntimeException $e) {
        // db_run оборачивает false в RuntimeException при MYSQLI_REPORT_OFF.
        $code=$e instanceof mysqli_sql_exception ? $e->getCode() : mysqli_errno($GLOBALS['db']);
        if ($code !== 1062) throw $e;
        http_response_code(409);
        return false;
    }
    if ($result !== 1) {
        if (mysqli_errno($GLOBALS['db']) === 1062) {
            http_response_code(409);
            return false;
        }
        throw new RuntimeException('Не удалось сохранить одноразовое действие');
    }
    if (mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно сохранить одноразовое действие');
    return true;
}

/** Удаляет только записи, истёкшие больше суток назад; вызов планируется отдельно. */
function action_token_purge_expired(int $now, int $limit = 1000): int
{
    if ($now < ACTION_TOKEN_CLAIM_RETENTION || $limit < 1 || $limit > 10000) throw new InvalidArgumentException('Недопустимые параметры очистки');
    $result=db_exec('DELETE FROM `kolhoz_action_claim` WHERE `expires` < ? ORDER BY `expires` LIMIT ?', [$now-ACTION_TOKEN_CLAIM_RETENTION,$limit]);
    if ($result < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось очистить одноразовые действия');
    return $result;
}
