<?php
declare(strict_types=1);
require __DIR__ . '/../../../inc/lib/action_token.php';
session_save_path($argv[1]);
session_id($argv[2]);
session_start();
$ok = action_token_consume(7, 'transfer', $argv[3]);
if ($ok) {
    // Запись под той же блокировкой сессии изображает защищённое действие.
    $_SESSION['actions'] = ($_SESSION['actions'] ?? 0) + 1;
    usleep(250000);
}
echo $ok ? 'ok' : '409';
session_write_close();
