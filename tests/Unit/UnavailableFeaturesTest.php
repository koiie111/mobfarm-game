<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../inc/routes.php';

final class UnavailableFeaturesTest extends TestCase
{
    public function testRoutesRemainUnavailableForEitherFlagValue(): void
    {
        $before = app_config_current() ?? app_config_defaults();
        try {
            foreach ([false, true] as $enabled) {
                app_config_current(array_replace(app_config_defaults(), [
                    'FEATURE_PAYMENT' => $enabled, 'FEATURE_ACTIONS' => $enabled,
                ]));
                foreach (['payment' => 'inc/payment.php', 'web' => 'inc/payment/web.php',
                    'pok2' => 'inc/pokypka2.php', 'actions' => 'inc/actions.php'] as $key => $path) {
                    $routes = $key === 'web' ? ROUTES_MAIN_NEXT : ROUTES_MAIN_MIDDLE;
                    self::assertSame($path, route_first($routes, [$key => ''], 100));
                    http_response_code(200);
                    ob_start();
                    include dirname(__DIR__, 2) . '/' . $path;
                    $output = ob_get_clean();
                    self::assertSame(404, http_response_code());
                    self::assertStringContainsString('Раздел недоступен', $output);
                    self::assertStringNotContainsString('WebMoney', $output);
                }
            }
        } finally {
            app_config_current($before);
            http_response_code(200);
        }
    }

    public function testActiveViewsDoNotAdvertiseUnavailableFunctions(): void
    {
        foreach (['inc/foot.php', 'inc/center.php', 'inc/converter.php', 'inc/functions.php'] as $file) {
            $source = file_get_contents(dirname(__DIR__, 2) . '/' . $file);
            self::assertIsString($source);
            self::assertStringNotContainsString('?payment', $source);
            self::assertStringNotContainsString('?actions', $source);
        }
    }
}
