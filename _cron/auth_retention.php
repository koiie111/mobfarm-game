<?php
// Очистка допускается только из планировщика CLI.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Доступ запрещён'); }
require_once __DIR__ . '/../inc/bootstrap.php';
try {
    bootstrap_cli();
    $keep = (int) app_config_get('LOGIN_KEEP');
    if ($keep < (int) app_config_get('LOGIN_WINDOW')) {
        throw new RuntimeException('Срок хранения меньше окна блокировки.');
    }
    // Сохраняем те же границы, что при входе и восстановлении пароля.
    $now = time();
    db_exec('DELETE FROM `kolhoz_login_attempts` WHERE `time` < ?', [$now - $keep]);
    db_exec('DELETE FROM `kolhoz_password_reset` WHERE `expires` < ?', [$now - 86400]);
    echo "Очистка попыток входа и ссылок восстановления завершена.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Не удалось выполнить очистку попыток входа и ссылок восстановления.\n");
    exit(1);
}
