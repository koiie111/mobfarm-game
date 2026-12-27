<?php

final class AuthenticatedModuleContextTest extends \PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testMissingActorStopsBeforeDatabaseOrAction(): void
    {
        $_GET=['forum'=>'0'];
        try {
            foreach (['forum.php', 'lottery.php', 'kot.php', 'arena/buy_plant.php', 'converter.php', 'hydropinics.php', 'scarecrow.php', 'vetriak.php', 'talisman.php', 'perevod.php', 'perevod2.php', 'perevod3.php', 'perevod4.php', 'ruletka.php', 'rib.php', 'ruletkam.php', 'cash.php', 'Pet/index.php', 'f_myfarm.php', 'f_myfarm/new_ground.php', 'paseka.php', 'processing.php', 'new_petground.php', 'new_treeground.php', 'quest.php', 'mine/mymine.php', 'mine/new_mine.php', 'myfarm.php', 'mycellar.php', 'clean_grounds.php', 'clean_polks.php', 'cultivator.php', 'cultivator_all.php', 'cultivator_all2.php', 'harvest.php', 'harvest_all.php', 'harvest_all2.php', 'new_ground.php', 'new_polka2.php', 'seat.php', 'seat2.php', 'seat_all.php', 'seat_all2.php', 'water.php', 'water_all.php', 'f_myfarm/clean_grounds.php'] as $file) {
                foreach ([null, [], ['id'=>0, 'level'=>35]] as $ku) {
                    http_response_code(200);
                    ob_start();
                    include __DIR__.'/../../inc/'.$file;
                    $output=ob_get_clean();
                    self::assertSame(403, http_response_code(), $file);
                    self::assertSame('', $output, $file);
                }
            }
        } finally { http_response_code(200); }
    }
}
