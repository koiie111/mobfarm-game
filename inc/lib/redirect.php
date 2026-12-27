<?php
declare(strict_types=1);

// Location в старых обработчиках часто содержит только query или путь от корня установки.
function redirect_absolute_path(string $location, string $requestUri, string $scriptName): string
{
    if ($location === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $location)) return $location;
    if (!preg_match('~^/(?!/)[^?#\\\\\x00-\x20\x7f]*$~', $scriptName)) $scriptName = '/index.php';
    $base = dirname($scriptName);
    if ($base === '/' || $base === '.') $base = '';
    $path = explode('?', $requestUri, 2)[0];
    if (!preg_match('~^/(?!/)[^#\\\\\x00-\x20\x7f]*$~', $path)) $path = $scriptName;
    if ($location[0] === '?') return $path.$location;
    if ($location[0] === '/') {
        if ($base !== '' && ($location === $base || str_starts_with($location, $base.'/') || str_starts_with($location, $base.'?'))) return $location;
        return $base.$location;
    }
    // dirname('/farm/') возвращает '/', хотя относительная ссылка относится к /farm/.
    $directory = str_ends_with($path, '/') ? $path : dirname($path);
    return rtrim($directory, '/').'/'.$location;
}

// Вызывается перед отправкой заголовков, сохраняя статус и внешние URL.
function redirect_normalize_headers(): void
{
    foreach (headers_list() as $header) {
        if (stripos($header, 'Location:') !== 0) continue;
        $location = trim(substr($header, 9));
        $normalized = redirect_absolute_path($location, (string)($_SERVER['REQUEST_URI'] ?? ''), (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($normalized !== $location) header('Location: '.$normalized, true, http_response_code());
    }
}
