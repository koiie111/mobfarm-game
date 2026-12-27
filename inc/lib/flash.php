<?php
declare(strict_types=1);

/**
 * Сохраняет последнее сообщение данного вида, как прежние записи сессии.
 * @param array<string, mixed> $session
 */
function flash_add(array &$session, string $key, mixed $value): void
{
    $session[$key] = $value;
}

/**
 * Выводит имеющееся сообщение и удаляет его после успешного вывода.
 * @param array<string, mixed> $session
 */
function flash_render(array &$session, string $key, callable $render): void
{
    if (!isset($session[$key])) return;
    $render($session[$key]);
    unset($session[$key]);
}
