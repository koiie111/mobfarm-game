<?php
declare(strict_types=1);

/** Общий обработчик: в журнал и ответ не попадают сообщения ошибок, SQL и параметры запроса. */
function bootstrap_install_error_handlers(): void
{
    static $installed = false;
    if ($installed) return;
    $installed = true;
    $requestId = bin2hex(random_bytes(16));
    $web = PHP_SAPI !== 'cli';
    $debug = static fn(): bool => function_exists('app_config_current') && app_config_current() !== null
        ? (bool)app_config_get('APP_DEBUG') : getenv('APP_DEBUG') === '1';
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? 'CLI');
    if (!in_array($method, ['GET', 'POST', 'HEAD', 'CLI'], true)) $method = 'OTHER';
    // Разрешаем только названия штатных точек входа: прочие пути и query могут содержать секреты.
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $path = in_array($script, ['/index.php', '/guest.php', '/toponline.php'], true) ? $script : '/';
    $log = static function (string $kind, int $severity, string $file, int $line, string $class = '') use ($requestId, $method, $path): void {
        $user = $GLOBALS['ku']['id'] ?? null;
        $entry = ['request_id'=>$requestId, 'kind'=>$kind, 'method'=>$method, 'path'=>$path,
            'user_id'=>is_numeric($user) && (int)$user > 0 ? (int)$user : null,
            'severity'=>$severity, 'file'=>basename($file), 'line'=>$line];
        if ($class !== '') $entry['exception_class']=$class;
        error_log((string)json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    };
    if ($web) {
        if (!headers_sent()) header('X-Request-ID: '.$requestId);
        ob_start();
    }
    set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($log): bool {
        if (!(error_reporting() & $severity)) return false;
        $log('php_error', $severity, $file, $line);
        if ($severity === E_USER_ERROR || $severity === E_RECOVERABLE_ERROR) {
            throw new ErrorException('Внутренняя ошибка приложения', 0, $severity, $file, $line);
        }
        return true;
    });
    set_exception_handler(static function (Throwable $error) use ($log, $requestId, $web, $debug): void {
        $log('exception', 0, $error->getFile(), $error->getLine(), get_class($error));
        $details = $debug() ? get_class($error).' — '.basename($error->getFile()).':'.$error->getLine() : '';
        if (!$web) {
            fwrite(STDERR, "Что-то пошло не так. Код: $requestId".($details !== '' ? "\n$details" : '')."\n");
            exit(1);
        }
        while (ob_get_level() > 0) {
            if (!ob_end_clean()) break;
        }
        http_response_code(500);
        if (!headers_sent()) header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Ошибка</title><body><h1>Что-то пошло не так</h1><p>Код: '.htmlspecialchars($requestId, ENT_QUOTES, 'UTF-8').'</p>';
        if ($details !== '') echo '<p>'.htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>';
        echo '</body></html>';
    });
}
