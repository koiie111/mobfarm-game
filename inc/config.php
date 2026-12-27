<?php

/** Публичные значения по умолчанию; секреты и адрес установки не задаются. */
function app_config_defaults(): array
{
    return [
        'DB_HOST'=>null, 'DB_USER'=>null, 'DB_PASSWORD'=>null, 'DB_NAME'=>null,
        'BASE_URL'=>'', 'APP_TIMEZONE'=>'', // Пустой часовой пояс сохраняет php.ini (в Docker Europe/Moscow).
        'DEBUG_SQL'=>false, 'DEBUG_PROFILE'=>false, 'APP_DEBUG'=>false,
        'CATALOG_CACHE_DIR'=>'', 'CATALOG_INSTALLATION'=>'',
        'MAIL_RETENTION_DAYS'=>365, 'WORKER_TICK_INTERVAL'=>1,
        'LOGIN_WINDOW'=>600, 'LOGIN_MAX_PER_IP'=>10, 'LOGIN_MAX_PER_NICK'=>5, 'LOGIN_KEEP'=>86400,
        'GIFT_RATE_LIMIT'=>5, 'GIFT_RATE_WINDOW_SECONDS'=>60,
        'GIFT_MESSAGE_MAX_CHARS'=>512, 'BROADCAST_MESSAGE_MAX_CHARS'=>1024,
        'FEATURE_PAYMENT'=>false, 'FEATURE_ACTIONS'=>false,
    ];
}

/** Загрузить настройки: окружение > локальный файл > значения по умолчанию. */
function app_config_load(?string $localFile = null, ?array $environment = null): array
{
    $defaults=app_config_defaults();
    $localFile ??= __DIR__.'/config.local.php';
    $local=[];
    if (is_file($localFile)) {
        $local=(static function (string $file): array {
            include $file;
            $values=$app_config ?? [];
            if (!is_array($values)) throw new InvalidArgumentException('Некорректная локальная конфигурация');
            $legacy=['DB_HOST'=>$sot_db_host ?? null, 'DB_USER'=>$sot_db_user_name ?? null,
                'DB_PASSWORD'=>$sot_db_password ?? null, 'DB_NAME'=>$sot_db_name ?? null,
                'BASE_URL'=>$sot_base_url ?? null];
            return array_replace(array_filter($legacy, static fn($v)=>$v !== null), $values);
        })($localFile);
    }
    $environment ??= getenv();
    $result=$defaults;
    foreach ($defaults as $key=>$default) {
        $value=array_key_exists($key,$local) ? $local[$key] : $default;
        // Пустые BASE_URL/APP_TIMEZONE и DB_HOST/USER/NAME сохраняют исторический fallback.
        if (array_key_exists($key,$environment) && $environment[$key] !== false
            && ($environment[$key] !== '' || $key === 'DB_PASSWORD')) $value=$environment[$key];
        if (is_bool($default)) {
            if (is_bool($value)) $result[$key]=$value;
            elseif (is_string($value) && in_array(strtolower($value),['1','true','yes','on','0','false','no','off'],true))
                $result[$key]=in_array(strtolower($value),['1','true','yes','on'],true);
            else throw new InvalidArgumentException('Некорректное значение конфигурации: '.$key);
        } elseif (is_int($default)) {
            $parsed=(is_int($value) || is_string($value)) ? filter_var($value,FILTER_VALIDATE_INT) : false;
            if ($parsed === false || $parsed < 1 || ($key === 'MAIL_RETENTION_DAYS' && $parsed > intdiv(PHP_INT_MAX,86400))
                || ($key === 'WORKER_TICK_INTERVAL' && $parsed > intdiv(PHP_INT_MAX,1000000)))
                throw new InvalidArgumentException('Некорректное значение конфигурации: '.$key);
            $result[$key]=$parsed;
        } else {
            if ($value !== null && !is_string($value)) throw new InvalidArgumentException('Некорректное значение конфигурации: '.$key);
            $result[$key]=$value;
        }
    }
    return $result;
}

/** Активировать настройки для legacy include и передать уже существующие имена БД/URL. */
function app_config_activate(?string $localFile = null, ?array $environment = null): array
{
    $config=app_config_load($localFile,$environment);
    app_config_current($config);
    foreach (['sot_db_host'=>'DB_HOST','sot_db_user_name'=>'DB_USER','sot_db_password'=>'DB_PASSWORD',
        'sot_db_name'=>'DB_NAME','sot_base_url'=>'BASE_URL'] as $global=>$key) {
        if ($config[$key] !== null) $GLOBALS[$global]=$config[$key];
        else unset($GLOBALS[$global]);
    }
    // Переходный контракт BUG-23; иные настройки доступны через app_config_get().
    foreach (['GIFT_RATE_LIMIT','GIFT_RATE_WINDOW_SECONDS'] as $name) if (!defined($name)) define($name,$config[$name]);
    return $config;
}

/** Настройки запроса хранятся внутри функции, не в области legacy include. */
function app_config_current(?array $replacement = null): ?array
{
    static $active = null;
    if ($replacement !== null) $active = $replacement;
    return $active;
}

function app_config_get(string $key): mixed
{
    $config=app_config_current() ?? app_config_defaults();
    if (!array_key_exists($key,$config)) throw new InvalidArgumentException('Неизвестный параметр конфигурации');
    return $config[$key];
}
