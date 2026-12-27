<?php
declare(strict_types=1);

// Игра может размещаться на любом домене, IP и в подкаталоге.
// Для ссылок в письмах нужен доверенный адрес из конфигурации, а не HTTP_HOST.
function site_base_url(): string
{
    $localUrl = $GLOBALS['sot_base_url'] ?? '';
    $url = getenv('BASE_URL') ?: (is_string($localUrl) ? $localUrl : '');
    $url = rtrim($url, '/');
    if (preg_match('/[\x00-\x20\x7f\\\\<>"\']/', $url)
        || !preg_match('#^https?://#i', $url)
        || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['query']) || isset($parts['fragment'])) {
        return '';
    }
    return $url;
}

// Учитываем настроенный адрес и адрес текущего виртуального хоста без привязки к домену.
/**
 * @return list<string>
 */
function site_own_hosts(string $baseUrl, string $httpHost, string $serverName): array
{
    $hosts = [];
    foreach ([$baseUrl, 'http://' . $httpHost, 'http://' . $serverName] as $url) {
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') $hosts[] = $host;
    }
    return array_values(array_unique($hosts));
}
