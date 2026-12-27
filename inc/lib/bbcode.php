<?php
declare(strict_types=1);

require_once __DIR__ . '/site.php';

// SEC-07.01: адрес картинки проверяем до обработки ссылок и другой разметки.
/**
 * @param list<string> $ownHosts
 */
function bbcode_image(string $escapedUrl, array $ownHosts): ?string
{
    $url = html_entity_decode($escapedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Не допускаем расхождения между parse_url и разбором URL браузером.
    if (preg_match('/[\x00-\x20\x7f\\\\<>"\'\[\]]/', $url)
        || !preg_match('#^https?://#i', $url)
        || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $host = strtolower(rtrim($parts['host'], '.'));
    foreach ($ownHosts as $ownHost) {
        $ownHost = strtolower(rtrim($ownHost, '.'));
        $bareHost = preg_replace('/^www\./', '', $ownHost);
        if ($host === $ownHost || $host === $bareHost || $host === 'www.' . $bareHost) {
            return null;
        }
    }
    return '<img src="' . hsc($url) . '" loading="lazy" referrerpolicy="no-referrer"/>';
}
