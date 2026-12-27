<?php
declare(strict_types=1);

require_once __DIR__ . '/site.php';

// Восстановление пароля по одноразовой ссылке (SEC-03).
// В БД хранится только sha256 токена; сам токен существует только в письме.

const RESET_TTL = 3600;       // срок жизни ссылки, секунд
const RESET_PER_HOUR = 3;     // запросов в час на аккаунт и на IP

// Адрес сайта для ссылок в письмах. Никогда не берётся из HTTP_HOST (Host header injection).
// Приоритет: BASE_URL, затем $sot_base_url; фиксированного адреса по умолчанию нет.
function reset_base_url(): string
{
    return site_base_url();
}

function reset_token_hash(string $token): string
{
    return hash('sha256', $token);
}

// Создаёт токен и отправляет письмо. Результат наружу не раскрывается: ответ страницы одинаков всегда.
function reset_request(string $nick, string $email, string $ip): void
{
    $base = reset_base_url();
    // Без адреса установки не создаём токен и не отправляем ссылку на чужой сайт.
    if ($base === '') return;
    $user = db_fetch_assoc(db_querll(
        'SELECT `id`, `nick`, `email` FROM `kolhoz_user` WHERE `nick` = ? AND `email` = ? LIMIT 1',
        [$nick, $email]
    ));
    if (!$user || $user['email'] === '' || preg_match('/[\r\n<>,;]/', $user['email'])) {
        return;
    }
    $now = time();
    // Просроченные ссылки старше суток чистим по пути, отдельного cron не требуется
    db_querll('DELETE FROM `kolhoz_password_reset` WHERE `expires` < ?', [$now - 86400]);
    $recent = (int)db_result(db_querll(
        'SELECT COUNT(*) FROM `kolhoz_password_reset` WHERE (`id_user` = ? OR `ip` = ?) AND `created` > ?',
        [$user['id'], $ip, $now - 3600]
    ), 0);
    if ($recent >= RESET_PER_HOUR) {
        return;
    }
    $token = bin2hex(random_bytes(32));
    db_querll(
        'INSERT INTO `kolhoz_password_reset` (`id_user`, `token_hash`, `expires`, `used`, `created`, `ip`) VALUES (?, ?, ?, 0, ?, ?)',
        [$user['id'], reset_token_hash($token), $now + RESET_TTL, $now, $ip]
    );

    $host = parse_url($base, PHP_URL_HOST);
    $link = $base . '/?pass&reset=' . $token;
    $linkHtml = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $nickHtml = htmlspecialchars($user['nick'], ENT_QUOTES, 'UTF-8');
    $subject = 'Восстановление пароля';
    $body = "Здравствуйте, {$nickHtml}.<br />\n"
        . "Чтобы задать новый пароль, перейдите по ссылке (действует 1 час, одноразовая):<br />\n"
        . "<a href='{$linkHtml}'>{$linkHtml}</a><br />\n"
        . "Если вы не запрашивали смену пароля, просто проигнорируйте это письмо.<br />\n"
        . "С уважением, администрация сайта<br />\n";
    $headers = "From: \"password@{$host}\" <password@{$host}>\n"
        . "Content-Type: text/html; charset=utf-8\n";
    mail($user['email'], '=?utf-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}

// Строка токена, если он существует, не использован и не просрочен.
/**
 * @return array<string, mixed>|null
 */
function reset_find(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        return null;
    }
    $row = db_fetch_assoc(db_querll(
        'SELECT `id`, `id_user` FROM `kolhoz_password_reset` WHERE `token_hash` = ? AND `used` = 0 AND `expires` > ? LIMIT 1',
        [reset_token_hash($token), time()]
    ));
    return $row ?: null;
}

// Меняет пароль по токену. Токен гасится атомарным UPDATE, поэтому двойное использование невозможно.
function reset_apply(string $token, string $newPassword): bool
{
    $row = reset_find($token);
    if (!$row) {
        return false;
    }
    db_querll('UPDATE `kolhoz_password_reset` SET `used` = 1 WHERE `id` = ? AND `used` = 0', [$row['id']]);
    if (db_affected_rows() !== 1) {
        return false;
    }
    db_querll('UPDATE `kolhoz_user` SET `password` = ? WHERE `id` = ?', [auth_hash($newPassword), $row['id_user']]);
    // Остальные ссылки этого игрока больше не нужны.
    db_querll('DELETE FROM `kolhoz_password_reset` WHERE `id_user` = ? AND `id` <> ?', [$row['id_user'], $row['id']]);
    return true;
}
