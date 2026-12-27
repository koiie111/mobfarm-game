<?php
declare(strict_types=1);

// Ограничение попыток входа на стороне сервера (SEC-04). Счётчик живёт в БД,
// поэтому не обходится сбросом cookie или новой сессией.

require_once __DIR__.'/../config.php';

function login_throttle_nick(string $nick): string
{
    return mb_strtolower(mb_substr($nick, 0, 64));
}

// Заблокирован ли вход для этой пары ник/IP. Заблокированные попытки в счётчик не попадают:
// иначе чужой перебор ника продлевал бы блокировку жертве бесконечно.
function login_throttle_blocked(string $nick, string $ip, ?int $now = null): bool
{
    $since = ($now ?? time()) - app_config_get('LOGIN_WINDOW');
    $perIp = (int)db_result(db_querll('SELECT COUNT(*) FROM `kolhoz_login_attempts` WHERE `ip` = ? AND `time` > ?', [$ip, $since]), 0);
    if ($perIp >= app_config_get('LOGIN_MAX_PER_IP')) {
        return true;
    }
    $perNick = (int)db_result(db_querll('SELECT COUNT(*) FROM `kolhoz_login_attempts` WHERE `nick` = ? AND `time` > ?', [login_throttle_nick($nick), $since]), 0);
    return $perNick >= app_config_get('LOGIN_MAX_PER_NICK');
}

function login_throttle_fail(string $nick, string $ip, ?int $now = null): void
{
    $now ??= time();
    db_querll('INSERT INTO `kolhoz_login_attempts` (`ip`, `nick`, `time`) VALUES (?, ?, ?)', [$ip, login_throttle_nick($nick), $now]);
    // Старые записи чистим по пути; отдельное задание cron (OPS-04) может делать то же
    db_querll('DELETE FROM `kolhoz_login_attempts` WHERE `time` < ?', [$now - app_config_get('LOGIN_KEEP')]);
}

// После успешного входа сбрасываем неудачи этого ника с этого IP. Счётчик самого IP остаётся:
// иначе перебор чужих паролей можно было бы обнулять входом в собственный аккаунт.
function login_throttle_clear(string $nick, string $ip): void
{
    db_querll('DELETE FROM `kolhoz_login_attempts` WHERE `nick` = ? AND `ip` = ?', [login_throttle_nick($nick), $ip]);
}
