<?php

final class IncDirectAccessTest extends HttpTestCase
{
    public function testPhpModulesAreNotReachableOrExecutedOverHttp(): void
    {
        self::resetDb();
        $before = $this->user('t_mid');
        foreach (['inc/lib/auth.php', 'inc/Pet/Cron24441.php', 'inc/start.php', 'inc/lib/auth.php/extra'] as $path) {
            self::assertContains($this->get($path, false)['code'], [403,404], $path);
        }
        $after = $this->user('t_mid');
        self::assertSame($before['money'], $after['money']);
        self::assertSame($before['rubies'], $after['rubies']);
    }

    public function testArchivedAlternativesAreNotPublicAtOldOrNewPaths(): void
    {
        foreach (['licen.php','rubalka.php','bega.php','dart.php','firma.php','go_boy.php','lottery3.php','admin/admin.cleaner.php','admin/admin.spam.php','admin/admin.spam_log.php','foot0.php','foot1.php','foot2.php',
            'forest/bag.php','forest/bag_all.php','forest/buy_forest.php','forest/forest.php',
            'forest/level.php','forest/level_all.php','forest/new_woodground.php','forest/sell_forest.php',
            'pekar/bomb.php','pekar/bomb_all.php','pekar/change_mine.php','pekar/change_mine_all.php',
            'pekar/clean_mine.php','pekar/hat_work.php','pekar/hat_work_all.php','pekar/magnet.php',
            'pekar/magnet_all.php','pekar/new_mine.php','pekar/pekar.php',
            'mypool.php','mypool/autocrane.php','mypool/change_fish.php','mypool/clean_pools.php',
            'mypool/fishfooder.php','mypool/incubator.php','mypool/incube.php','mypool/incube_all.php',
            'mypool/new_pool.php','mypool/sell.php','mypool/sell_all.php',
            'factories/buy_animal.php','factories/factories.php','factories/food.php','factories/food_all.php',
            'factories/level.php','factories/level_all.php','factories/money.php','factories/money_all.php',
            'factories/new_petground.php','factories/sell_animal.php',
            'fish.php','fish/change_fish.php','fish/change_soil.php','fish/clean_grounds1.php',
            'fish/harvest.php','fish/harvest_all.php','fish/new_pond.php','fish/seat.php','fish/seat_all.php',
            'fish/soil.php','fish/soil_all.php','fish/spond.php','fish/spond_all.php','fish/water.php','fish/water_all.php',
            'ter/bomb.php','ter/hat_work.php','ter/magnet.php','ter/new_mine.php',
            'admin.pr.php','admin.userr.php','admin.users2.php','admin.works.php','admin_trees.php',
            'bfoot.php','index.php','rzak.php','izg.php','harvj_all.php',
            'mywork.php','arend.php','money_work.php','works_seat.php',
            'mygarden.php','change_tree.php','change_isoil.php','plug_all.php','plug.php','sbor_all.php','sbor.php',
            'iseat_all.php','iseat.php','isoil_all.php','isoil.php','harv_all.php','harv.php','clean_sad.php','new_sad.php',
            'sh_myfarm.php','sh_skr.php','sh_warehouse.php',
            'cellar.php','cellar_info.php','change_recipes.php','new_polka.php','buy_food.php','buy_recipes.php',
            'clean.php','clean_all.php','clean_almaz.php','clean_polka.php','online1.php','uff.php',
            'antihack.php','sqlinj.php',
            '1000rub.php','5000rub.php','derevo.php','kazl.php','payment_euro.php','pkeyp.php','zkl.php'] as $file) {
            // Вложенные серверные запреты могут вернуть 403 раньше RewriteRule.
            self::assertContains($this->get('inc/'.$file, false)['code'], [403, 404], 'inc/'.$file);
            self::assertContains($this->get('attic/inc/'.$file, false)['code'], [403, 404], 'attic/inc/'.$file);
        }
    }

    public function testFrontControllerAndStaticImagesRemainAvailable(): void
    {
        $this->loginAs('t_mid');
        self::assertSame(200, $this->get('?myfarm')['code']);
        self::assertSame(200, $this->get('inc/Pet/1.png', false)['code']);
    }
}
