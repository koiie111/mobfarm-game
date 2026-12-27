<?php
declare(strict_types=1);

// Проверка старого MD5 и современных хешей без раскрытия пароля.
/**
 * @param array<string, mixed> $user
 */
function auth_verify(array $user, string $plain): bool
{
    $hash = $user['password'] ?? '';
    if (!is_string($hash) || $hash === '') {
        return false;
    }
    return str_starts_with($hash, '$')
        ? password_verify($plain, $hash)
        : (bool)preg_match('/^[a-f0-9]{32}$/D', $hash) && hash_equals($hash, md5($plain));
}

// Проверяем алгоритм отдельно: PASSWORD_DEFAULT может измениться в будущей PHP.
function auth_is_bcrypt(string|int|null $algorithm): bool
{
    return $algorithm === PASSWORD_BCRYPT;
}

function auth_hash(string $plain): string
{
    // Лимит интерфейса — символы; bcrypt обрезает Unicode-пароль после 72 байт.
    $algorithm = auth_is_bcrypt(PASSWORD_DEFAULT) && strlen($plain) > 72
        ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($plain, $algorithm);
}

function auth_needs_rehash(string $hash): bool
{
    // Не переводим длинные пароли обратно на bcrypt при следующем входе.
    $algorithm = str_starts_with($hash, '$argon2id$') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_needs_rehash($hash, $algorithm);
}

// Один поиск по нику; смена хеша не перезаписывает параллельную смену пароля.
function auth_login(string $nick, string $plain): ?int
{
    $user = db_fetch_assoc(db_querll('SELECT `id`, `password` FROM `kolhoz_user` WHERE `nick` = ? LIMIT 1', [$nick]));
    if (!$user || !auth_verify($user, $plain)) {
        return null;
    }
    if (auth_needs_rehash($user['password'])) {
        if (!db_querll('UPDATE `kolhoz_user` SET `password` = ? WHERE `id` = ? AND `password` = ?', [auth_hash($plain), $user['id'], $user['password']])) {
            return null;
        }
        if (db_affected_rows() !== 1) {
            // Другой вход мог уже обновить хеш; сверяем актуальный пароль.
            $current = db_fetch_assoc(db_querll('SELECT `password` FROM `kolhoz_user` WHERE `id` = ?', [$user['id']]));
            if (!$current || !auth_verify($current, $plain)) {
                return null;
            }
        }
    }
    return (int)$user['id'];
}
