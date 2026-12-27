<?php
declare(strict_types=1);

// CSRF-токены (SEC-05.01). Токен хранится в сессии, в запросе передаётся параметром «t».
// Только функции, без побочных эффектов при подключении. Сессия должна быть уже запущена.

const CSRF_PARAM = 't';

// Токен текущей сессии; создаётся при первом обращении.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Скрытое поле для POST-формы.
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_PARAM . '" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}

// Хвост для ссылки-действия: "&t=...".
function csrf_q(): string
{
    return '&' . CSRF_PARAM . '=' . csrf_token();
}

// Верен ли переданный токен (сравнение за постоянное время).
function csrf_valid(mixed $given): bool
{
    if (!is_string($given) || $given === '') {
        return false;
    }
    $expected = $_SESSION['csrf_token'] ?? null;
    return is_string($expected) && $expected !== '' && hash_equals($expected, $given);
}

function csrf_require_token(mixed $given): void
{
    if (csrf_valid($given)) {
        return;
    }
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo 'Запрос отклонён: неверный или устаревший токен. Вернитесь назад, обновите страницу и повторите действие.';
    exit;
}

// Обычные действия передают токен в поле t. Старая ссылка выхода передаёт его в outlogin.
function csrf_check(): void
{
    csrf_require_token($_POST[CSRF_PARAM] ?? $_GET[CSRF_PARAM] ?? null);
}
