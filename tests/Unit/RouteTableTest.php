<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/routes.php';

final class RouteTableTest extends TestCase
{
    public function testConfiguredRouteFilesExist(): void
    {
        $paths = array_merge(array_values(ROUTES_EARLY), array_values(ROUTES_INDEPENDENT),
            array_values(ROUTES_OBJECTS), array_values(ROUTES_LAST),
            array_values(ROUTES_HELP_PRIMARY), array_values(ROUTES_HELP_SECONDARY));
        foreach ([ROUTES_FIRST, ROUTES_SECOND, ROUTES_TICKETS, ROUTES_PET, ROUTES_MAIN_PREFIX,
            ROUTES_MAIN_NEXT, ROUTES_MAIN_MIDDLE, ROUTES_MAIN_PUBLIC, ROUTES_MAIN_AFTER_PROFILE,
            ROUTES_MAIN_SOCIAL, ROUTES_MAIN_TAIL, ROUTES_SECONDARY_PREFIX, ROUTES_SECONDARY_SOCIAL,
            ROUTES_SECONDARY_TAIL, ROUTES_TARGET_SECONDARY] as $routes) {
            foreach ($routes as $route) $paths[] = $route[1];
        }
        foreach ([ROUTES_PROFILE_PRIMARY, ROUTES_PROFILE_SECONDARY, ROUTES_TARGET_PRIMARY] as $routes) {
            foreach ($routes as $route) $paths[] = $route[2];
        }
        foreach (array_unique($paths) as $path) {
            if (in_array($path, [ROUTE_NOT_FOUND, ROUTE_NOOP, ROUTE_LEGACY_ARENA], true)) continue;
            self::assertFileExists(dirname(__DIR__, 2) . '/' . $path, $path);
        }
    }

    public function testFallbackDoesNotRunAnotherPagesAction(): void
    {
        self::assertTrue(route_single_page(['mailing' => '']));
        self::assertFalse(route_single_page(['mailing' => '', 'harvest_all' => '']));
        self::assertTrue(route_single_page(['workman' => '', 'id' => '1']));
        self::assertTrue(route_single_page(['licen' => '', 't' => 'token']));
        self::assertFalse(route_shop_page(['shop' => 'unknown']));
        self::assertFalse(route_shop_page(['shop' => 'helicopter']));
        self::assertTrue(route_shop_page(['shop' => 'helicopter', '1' => '']));
    }

    public function testAdminRoutesAreExplicitAndDoNotContainTheMissingSettingsPage(): void
    {
        self::assertArrayNotHasKey('setting', ROUTES_ADMIN);
        self::assertArrayNotHasKey('../config.local', ROUTES_ADMIN);
        foreach (ROUTES_ADMIN as $name => $path) {
            self::assertSame('inc/admin.' . $name . '.php', $path);
            self::assertFileExists(dirname(__DIR__, 2) . '/' . $path);
        }
    }

    public function testEverySingleEntryAndPriority(): void
    {
        foreach ([ROUTES_FIRST, ROUTES_SECOND, ROUTES_TICKETS, ROUTES_PET, ROUTES_MAIN_PREFIX, ROUTES_MAIN_NEXT, ROUTES_MAIN_MIDDLE, ROUTES_MAIN_PUBLIC, ROUTES_MAIN_AFTER_PROFILE, ROUTES_MAIN_SOCIAL, ROUTES_MAIN_TAIL, ROUTES_SECONDARY_PREFIX, ROUTES_SECONDARY_SOCIAL, ROUTES_SECONDARY_TAIL] as $routes) {
            foreach ($routes as [$key, $path, $minimum]) {
                $expected = $path === ROUTE_LEGACY_ARENA ? ROUTE_NOT_FOUND : $path;
                self::assertSame($expected, route_first($routes, [$key => ''], $minimum ?? 1, true));
                if ($minimum !== null) self::assertNull(route_first($routes, [$key => ''], $minimum - 1));
            }
            [$firstKey, $firstPath] = $routes[0];
            [$lastKey] = $routes[count($routes) - 1];
            self::assertSame($firstPath, route_first($routes, [$lastKey => '', $firstKey => ''], 100));
        }
        foreach ([ROUTES_HELP_PRIMARY, ROUTES_HELP_SECONDARY] as $helpRoutes) {
            foreach ($helpRoutes as $value => $path) self::assertSame($path, route_help($helpRoutes, ['help' => $value]));
            self::assertNull(route_help($helpRoutes, ['help' => ['plants']]));
        }
        self::assertNull(route_help(ROUTES_HELP_PRIMARY, ['help' => 'recipes']));
        self::assertSame('inc/hr.php', route_help(ROUTES_HELP_SECONDARY, ['help' => 'recipes']));
        self::assertNull(route_first(ROUTES_MAIN_PUBLIC, ['rating' => '', 'collective' => '1'], 100));
        self::assertSame('inc/paseka.php', route_first(ROUTES_MAIN_PREFIX, ['processing' => '', 'paseka' => ''], 100));
        self::assertNull(route_first(ROUTES_MAIN_PREFIX, ['adminprivet' => ''], 100));
        self::assertSame(ROUTE_NOT_FOUND, route_first(ROUTES_MAIN_PREFIX, ['adminprivet' => ''], 100, true));
        self::assertNull(route_first(ROUTES_MAIN_MIDDLE, ['mycellar'=>'', 'cultivator_all2'=>'', 'harvest_all2'=>''], 100));
        self::assertSame('inc/mycellar.php', route_first(ROUTES_MAIN_TAIL, ['mycellar'=>'', 'cultivator_all2'=>'', 'harvest_all2'=>''], 100));
        self::assertNull(route_first(ROUTES_FIRST, ['arena' => null], 100));
        self::assertNull(route_first(ROUTES_FIRST, ['arena' => ''], 24));
        self::assertSame('inc/arena.php', route_first(ROUTES_SECOND, ['arena' => ''], 24));
        self::assertSame('inc/arena/index.php', route_first(ROUTES_FIRST, ['arena' => ''], 25));
        self::assertSame(ROUTE_NOT_FOUND, route_first(ROUTES_SECOND, ['battle' => ''], 24));
        self::assertSame(ROUTE_NOOP, route_first(ROUTES_SECOND, ['battle' => '', 'mymine' => ''], 25));
    }
    public function testLicenceUsesClosedHandlerAndFishingIsNotRouted(): void
    {
        self::assertSame('inc/licen.php',route_first(ROUTES_MAIN_PREFIX,['licen'=>''],30));
        foreach ([ROUTES_FIRST, ROUTES_SECOND, ROUTES_TICKETS, ROUTES_PET, ROUTES_MAIN_PREFIX,
            ROUTES_MAIN_NEXT, ROUTES_MAIN_MIDDLE, ROUTES_MAIN_PUBLIC, ROUTES_MAIN_AFTER_PROFILE,
            ROUTES_MAIN_SOCIAL, ROUTES_MAIN_TAIL, ROUTES_SECONDARY_PREFIX, ROUTES_SECONDARY_SOCIAL,
            ROUTES_SECONDARY_TAIL] as $routes) {
            self::assertNull(route_first($routes,['rubalka'=>''],30,true));
        }
    }

    public function testLegacyRandomPagesHaveNoConfiguredRoute(): void
    {
        $tables=[ROUTES_FIRST,ROUTES_SECOND,ROUTES_TICKETS,ROUTES_PET,ROUTES_MAIN_PREFIX,
            ROUTES_MAIN_NEXT,ROUTES_MAIN_MIDDLE,ROUTES_MAIN_PUBLIC,ROUTES_MAIN_AFTER_PROFILE,
            ROUTES_MAIN_SOCIAL,ROUTES_MAIN_TAIL,ROUTES_SECONDARY_PREFIX,ROUTES_SECONDARY_SOCIAL,ROUTES_SECONDARY_TAIL];
        foreach (['bega','dart','firma','lottery3'] as $key) foreach ($tables as $routes) {
            self::assertNull(route_first($routes,[$key=>''],30,true),$key);
        }
        self::assertSame('inc/arena/go_boy.php',route_first(ROUTES_FIRST,['go_boy'=>''],25));
        self::assertNull(route_first(ROUTES_FIRST,['go_boy'=>''],24));
        self::assertSame(ROUTE_NOT_FOUND,route_first(ROUTES_SECOND,['go_boy'=>''],24));
        self::assertSame(ROUTE_NOOP,route_first(ROUTES_SECOND,['go_boy'=>''],25));
        self::assertSame(ROUTE_NOT_FOUND,route_first(ROUTES_FIRST,['firms'=>''],30));
    }

}
