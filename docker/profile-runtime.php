<?php
declare(strict_types=1);

/** Временный профилировщик overlay; не хранит SQL и параметры запросов. */
final class ProfileRuntime
{
    private static bool $enabled = false;
    private static int $queries = 0;
    /** @var array<string,array{int,int}> */
    private static array $starts = [];
    /** @var array<string,array{queries:int,ms:float}> */
    private static array $sections = [];

    public static function enable(): void
    {
        self::$enabled = getenv('DEBUG_PROFILE') === '1' && getenv('DB_NAME') === 'kolhoz_test'
            && app_config_get('DEBUG_PROFILE') === true && app_config_get('DB_NAME') === 'kolhoz_test';
        if (self::$enabled) header_register_callback(static function (): void {
            if (function_exists('redirect_normalize_headers')) redirect_normalize_headers();
            self::emit();
        });
    }

    public static function query(): void { if (self::$enabled) self::$queries++; }
    public static function begin(string $name): void
    {
        if (self::$enabled) self::$starts[$name] = [hrtime(true), self::$queries];
    }
    public static function end(string $name): void
    {
        if (!self::$enabled || !isset(self::$starts[$name])) return;
        [$start, $queries] = self::$starts[$name];
        self::$sections[$name] = ['queries' => self::$queries - $queries, 'ms' => (hrtime(true) - $start) / 1000000];
        unset(self::$starts[$name]);
    }
    public static function emit(): void
    {
        if (self::$enabled) header('X-Mobfarm-Profile: ' . base64_encode(json_encode(self::$sections, JSON_THROW_ON_ERROR)));
    }
}
