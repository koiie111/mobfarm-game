<?php
// Адрес установки задаётся конфигурацией, а не фиксированным доменом или Host.

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/password_reset.php';

final class SiteUrlTest extends TestCase
{
    public function testConfiguredAddresses(): void
    {
        $old = getenv('BASE_URL');
        try {
            $this->assertSame(['canonical.example', 'mirror.example', 'internal.example'], site_own_hosts('https://canonical.example/farm', 'mirror.example:8443', 'internal.example'));
            foreach (['https://game.example', 'http://192.0.2.10:8080/game', 'http://[2001:db8::1]:8080/game'] as $url) {
                putenv('BASE_URL=' . $url . '/');
                $this->assertSame($url, reset_base_url());
            }
        } finally {
            $old === false ? putenv('BASE_URL') : putenv('BASE_URL=' . $old);
        }
    }

    public function testMissingOrInvalidAddressHasNoForeignDomainFallback(): void
    {
        $old = getenv('BASE_URL');
        $hadLocal = array_key_exists('sot_base_url', $GLOBALS);
        $local = $GLOBALS['sot_base_url'] ?? null;
        try {
            unset($GLOBALS['sot_base_url']);
            foreach (['', 'javascript:alert(1)', 'https://user:pass@game.example', 'https://game.example/?bad=1', "https://game.example/\r\nX:bad"] as $url) {
                putenv('BASE_URL=' . $url);
                $this->assertSame('', reset_base_url());
                // При отсутствии адреса запрос завершается до обращения к БД.
                reset_request('t_mid', 't_mid@example.test', '192.0.2.1');
            }
            putenv('BASE_URL');
            $GLOBALS['sot_base_url'] = 'https://other.example/game/';
            $this->assertSame('https://other.example/game', reset_base_url());
            putenv('BASE_URL=https://env.example');
            $this->assertSame('https://env.example', reset_base_url());
        } finally {
            $old === false ? putenv('BASE_URL') : putenv('BASE_URL=' . $old);
            if ($hadLocal) $GLOBALS['sot_base_url'] = $local;
            else unset($GLOBALS['sot_base_url']);
        }
    }
}
