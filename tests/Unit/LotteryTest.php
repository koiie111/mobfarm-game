<?php
namespace LotteryTestHarness {
    function random_int(int $min, int $max): int
    {
        $i = $GLOBALS['lottery_random_index']++;
        return $GLOBALS['lottery_random'][$i] ?? $min;
    }
    function csrf_check(): void {}
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function action_token_issue($uid,$scope): string { return str_repeat('0',64); }
    function csrf_q(): string { return ''; }
    function rating($value): string { return (string)$value; }
    function hsc($value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
    function time_left($value): string { return (string)$value; }
    function minus_money($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'money', $amount, -1); }
    function plus_rating($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'rating', $amount); }

    function draw(array $random, array $effects = []): string
    {
        global $ku, $mc, $time;
        $GLOBALS['lottery_random'] = $random;
        $GLOBALS['lottery_random_index'] = 0;
        $_GET['start'] = '1';
        http_response_code(200);
        $_SESSION = [];
        $time = time();
        extract($effects, EXTR_SKIP);
        $source = file_get_contents(__DIR__ . '/../../inc/lottery.php');
        // Подвал относится к общей странице и не участвует в розыгрыше.
        // Внутри eval завершаем только включение и даём тесту проверить остаток и отсутствие выигрыша.
        $source = str_replace('header("Location:?lottery"); exit;', 'return;', $source, $replaced);
        if ($replaced !== 1) throw new \LogicException('Изменился переход при недостатке монет');
        $source = str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/experience.php';"], '', $source);
        ob_start();
        try {
            eval('namespace LotteryTestHarness; ?>' . $source);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}

namespace {
    require_once __DIR__ . '/../../inc/db.php';
    require_once __DIR__ . '/../../inc/lib/wallet.php';
    require_once __DIR__ . '/../../inc/lib/experience.php';

    final class LotteryTest extends \HttpTestCase
    {
        protected function setUp(): void
        {
            self::resetDb();
            $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
            // Журнал не участвует в расчёте призов; его постоянная схема проверяется отдельно.
            db_exec('CREATE TEMPORARY TABLE `kolhoz_lottery` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nick` VARCHAR(80), `present` DECIMAL(65,0), `time` INT, `id_user` INT NULL) ENGINE=InnoDB');
            db_exec("UPDATE `kolhoz_user` SET `money` = 20000000, `rubies` = 100, `level` = 35 WHERE `id` = 3");
            db_exec("INSERT INTO `kolhoz_collective` (`id`, `name`, `money`, `rubies`) VALUES (9001, 'lottery_test', 0, 50)");
            db_exec('UPDATE kolhoz_collective_user SET id_collective = 9001 WHERE id_user = 3');
            $GLOBALS['ku'] = db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
            $GLOBALS['mc'] = db_row('SELECT * FROM `kolhoz_collective` WHERE `id` = 9001');
        }

        public static function tearDownAfterClass(): void
        {
            // Розыгрыши меняют реальные анонимные призы и CT9001; следующий класс
            // должен получить исходную фикстуру, а не состояние последнего выигрыша.
            self::resetDb();
            parent::tearDownAfterClass();
        }

        protected function tearDown(): void
        {
            db_exec('DROP TEMPORARY TABLE `kolhoz_lottery`');
            unset($GLOBALS['ku'], $GLOBALS['mc']);
            parent::tearDown();
        }

        public function testMissingAnimalPrizeRollsBackAllEffects(): void
        {
            db_exec('DELETE FROM kolhoz_pet WHERE id = 3');
            $before=db_row('SELECT money,rubies,rating,time_shmel FROM kolhoz_user WHERE id = 3');
            $grounds=(int)db_val('SELECT COUNT(*) FROM kolhoz_petground WHERE id_user = 3');
            $html=\LotteryTestHarness\draw([7=>5, 18=>10, 34=>3]);
            self::assertSame(409, http_response_code());
            self::assertStringContainsString('Розыгрыш недоступен', $html);
            self::assertSame($before, db_row('SELECT money,rubies,rating,time_shmel FROM kolhoz_user WHERE id = 3'));
            self::assertSame($grounds, (int)db_val('SELECT COUNT(*) FROM kolhoz_petground WHERE id_user = 3'));
        }

        public function testMissingPlantPrizeRollsBackAllEffects(): void
        {
            db_exec('DELETE FROM kolhoz_plant WHERE id = 55');
            $before=db_row('SELECT money,rubies,rating,time_shmel FROM kolhoz_user WHERE id = 3');
            $stock=(int)db_val('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = 3');
            $html=\LotteryTestHarness\draw([18=>10, 30=>100]);
            self::assertSame(409, http_response_code());
            self::assertStringContainsString('Розыгрыш недоступен', $html);
            self::assertSame($before, db_row('SELECT money,rubies,rating,time_shmel FROM kolhoz_user WHERE id = 3'));
            self::assertSame($stock, (int)db_val('SELECT COUNT(*) FROM kolhoz_warehouse WHERE id_user = 3'));
        }

        public function testUnsupportedHighLevelDeclinesWithoutCharge(): void
        {
            db_exec('UPDATE kolhoz_user SET level = 150000 WHERE id = 3');
            $GLOBALS['ku']=db_row('SELECT * FROM kolhoz_user WHERE id = 3');
            $before=db_row('SELECT money,rubies,rating FROM kolhoz_user WHERE id = 3');
            $html=\LotteryTestHarness\draw([]);
            self::assertStringContainsString('Лотерея недоступна', $html);
            self::assertSame($before, db_row('SELECT money,rubies,rating FROM kolhoz_user WHERE id = 3'));
        }

        public function testLockedHighLevelDeclinesEvenWhenPageSnapshotIsOlder(): void
        {
            db_exec('UPDATE kolhoz_user SET level = 150000 WHERE id = 3');
            $before=db_row('SELECT money,rubies,rating FROM kolhoz_user WHERE id = 3');
            $html=\LotteryTestHarness\draw([]);
            self::assertStringContainsString('Лотерея недоступна', $html);
            self::assertSame($before, db_row('SELECT money,rubies,rating FROM kolhoz_user WHERE id = 3'));
        }

        public function testLastHistoricallySupportedLevelStillDraws(): void
        {
            db_exec('UPDATE kolhoz_user SET level = 149999 WHERE id = 3');
            $GLOBALS['ku']=db_row('SELECT * FROM kolhoz_user WHERE id = 3');
            \LotteryTestHarness\draw([]);
            self::assertSame('0', test_amount(db_val('SELECT money FROM kolhoz_user WHERE id = 3')));
            self::assertGreaterThan(0, (float)db_val('SELECT rating FROM kolhoz_user WHERE id = 3'));
        }

        public function testLongScarecrowPrizePreservesExistingDrawOutcomes(): void
        {
            $base = time() + 100000;
            foreach ([0 => false, 5 => true, 9 => true, 10 => true, 40 => false, 140 => false] as $draw => $wins) {
                db_exec('UPDATE `kolhoz_user` SET `money` = 20000000, `scarecrow_time` = ? WHERE `id` = 3', [$base]);
                $GLOBALS['ku'] = db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
                \LotteryTestHarness\draw([23 => $draw]);
                self::assertSame($base + ($wins ? 360000 : 0), (int)db_val('SELECT `scarecrow_time` FROM `kolhoz_user` WHERE `id` = 3'), "rsc2=$draw");
            }
        }

        public function testTwoPrizesAndCollectivePrizesAreAddedAndDisplayed(): void
        {
            // rr/rr2 и rrc/rrc1 дают по два выигрыша каждого вида.
            $html = \LotteryTestHarness\draw([3 => 200, 5 => 20, 11 => 5, 13 => 5]);
            $this->assertSame('15100', test_amount(db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3')));
            $this->assertSame('3050', test_amount(db_val('SELECT `rubies` FROM `kolhoz_collective` WHERE `id` = 9001')));
            $this->assertSame('0', test_amount(db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
            $this->assertStringContainsString('Ваш выигрыш', $html);
            $this->assertStringContainsString('10,000', $html);
            $this->assertStringContainsString("5'000", $html);
        }

        public function testPlayerWithoutCurrentMembershipKeepsPersonalPrize(): void
        {
            db_exec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
            \LotteryTestHarness\draw([3 => 200, 11 => 5]);
            self::assertSame('0', test_amount(db_val('SELECT money FROM kolhoz_user WHERE id = 3')));
            self::assertSame('10100', test_amount(db_val('SELECT rubies FROM kolhoz_user WHERE id = 3')));
            self::assertSame('50', test_amount(db_val('SELECT rubies FROM kolhoz_collective WHERE id = 9001')));
            self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_collective = 9001'));
        }

        public function testDissolvedCollectiveDoesNotCancelPersonalPrize(): void
        {
            db_exec('DELETE FROM kolhoz_collective WHERE id = 9001');
            \LotteryTestHarness\draw([3 => 200, 11 => 5]);
            self::assertSame('0', test_amount(db_val('SELECT money FROM kolhoz_user WHERE id = 3')));
            self::assertSame('10100', test_amount(db_val('SELECT rubies FROM kolhoz_user WHERE id = 3')));
            self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM kolhoz_collective_cash WHERE id_collective = 9001'));
        }

        public function testPrizeLogFailureRollsBackTheWholeDraw(): void
        {
            db_exec('ALTER TABLE `kolhoz_lottery` ADD CONSTRAINT `reject_prize` CHECK (`present` < 1)');
            $before = db_row('SELECT money, rubies, rating, time_shmel, time_shmel_lottery FROM kolhoz_user WHERE id = 3');
            $snapshot = $GLOBALS['ku']['rating'];
            mysqli_report(MYSQLI_REPORT_OFF);
            try {
                $failed = false;
                try { \LotteryTestHarness\draw([11 => 5, 18 => 10]); }
                catch (\RuntimeException $e) { $failed = true; }
                self::assertTrue($failed, 'Ошибка записи приза должна прервать розыгрыш');
                self::assertSame($before, db_row('SELECT money, rubies, rating, time_shmel, time_shmel_lottery FROM kolhoz_user WHERE id = 3'));
                self::assertSame($snapshot, $GLOBALS['ku']['rating']);
                self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM kolhoz_lottery'));
            } finally {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            }
        }

        public function testStaleLevelCannotBuyTicket(): void
        {
            db_exec('UPDATE kolhoz_user SET level = 34 WHERE id = 3');
            $before = db_row('SELECT money, rubies, rating FROM kolhoz_user WHERE id = 3');
            $html = \LotteryTestHarness\draw([11 => 5]);
            self::assertSame($before, db_row('SELECT money, rubies, rating FROM kolhoz_user WHERE id = 3'));
            self::assertSame(0, (int)db_val('SELECT COUNT(*) FROM kolhoz_lottery'));
            self::assertStringNotContainsString('Ваш выигрыш', $html);
        }

        public function testBonusesAndDoubleExperienceFromIncludeContext(): void
        {
            db_exec('UPDATE kolhoz_user SET rating = 0 WHERE id = 3');
            $GLOBALS['ku'] = db_row('SELECT * FROM kolhoz_user WHERE id = 3');
            $GLOBALS['ku']['opyt1'] = 25;
            $effects = ['opyt1_act' => 1, 'drakon_act' => 1, 'acva_act' => 1,
                'school_act' => 1, 'lib_act' => 1, 'dexp5' => 1, 'dexp' => 1];
            set_error_handler(static function (int $severity, string $message): never { throw new \ErrorException($message, 0, $severity); });
            try { \LotteryTestHarness\draw([], $effects); } finally { restore_error_handler(); }
            self::assertSame('3225000000', test_amount(db_val('SELECT rating FROM kolhoz_user WHERE id = 3')));
        }

        public function testEachBonusPreservesItsOwnExperienceFormula(): void
        {
            $cases = [
                [['opyt1_act' => 1], 37500000], [['drakon_act' => 1], 120000000],
                [['acva_act' => 1], 180000000], [['school_act' => 1], 60000000], [['sc_act' => 1], 60000000], [['vtr_act' => 1], 120000000],
                [['lib_act' => 1], 45000000], [['dexp5' => 1], 150000000],
                [['dexp' => 1], 60000000], [[], 30000000],
            ];
            foreach ($cases as [$effects, $expected]) {
                db_exec('UPDATE kolhoz_user SET money = 20000000, rating = 0 WHERE id = 3');
                $GLOBALS['ku'] = db_row('SELECT * FROM kolhoz_user WHERE id = 3');
                $GLOBALS['ku']['opyt1'] = 25;
                set_error_handler(static function (int $severity, string $message): never { throw new \ErrorException($message, 0, $severity); });
                try { \LotteryTestHarness\draw([], $effects); } finally { restore_error_handler(); }
                self::assertSame((string)$expected, test_amount(db_val('SELECT rating FROM kolhoz_user WHERE id = 3')));
            }
        }

        public function testStaleBalanceCannotBuyTicket(): void
        {
            db_exec('UPDATE `kolhoz_user` SET `money` = 1 WHERE `id` = 3');
            $html = \LotteryTestHarness\draw([11 => 5]);
            $this->assertSame('1', test_amount(db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3')));
            $this->assertSame('100', test_amount(db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3')));
            $this->assertStringNotContainsString('Ваш выигрыш', $html);
        }

        public function testCoincidentTimePrizesAccumulate(): void
        {
            $base = time() + 600;
            db_exec('UPDATE `kolhoz_user` SET `time_shmel` = ?, `time_yastreb` = ?, `time_drakon` = ?, `scarecrow_time` = ? WHERE `id` = 3', [$base, $base, $base, $base]);
            $GLOBALS['ku'] = db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
            $html = \LotteryTestHarness\draw([4 => 10, 18 => 10, 19 => 10, 20 => 10, 21 => 10, 22 => 10, 23 => 10]);
            $row = db_row('SELECT `time_shmel`, `time_yastreb`, `time_drakon`, `scarecrow_time` FROM `kolhoz_user` WHERE `id` = 3');
            foreach (['time_shmel', 'time_yastreb', 'time_drakon'] as $column) {
                $this->assertSame($base + 14400, (int)$row[$column]);
            }
            $this->assertSame($base + 399600, (int)$row['scarecrow_time']);
            $this->assertStringContainsString('Гром', $html);
            $this->assertStringContainsString('4 дня 4 часа', $html);
        }

        public function testFinalGroundAndPetgroundPrizesAreDisplayed(): void
        {
            db_exec('DELETE FROM `kolhoz_ground` WHERE `id_user` = 3');
            db_exec('DELETE FROM `kolhoz_petground` WHERE `id_user` = 3');
            for ($i = 0; $i < 34; $i++) db_exec('INSERT INTO `kolhoz_ground` (`id_user`) VALUES (3)');
            for ($i = 0; $i < 24; $i++) db_exec('INSERT INTO `kolhoz_petground` (`id_user`) VALUES (3)');
            $html = \LotteryTestHarness\draw([8 => 4, 10 => 8]);
            $this->assertSame('35', test_amount(db_val('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = 3')));
            $this->assertSame('25', test_amount(db_val('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = 3')));
            $this->assertStringContainsString('Новая грядка', $html);
            $this->assertStringContainsString('Новый загон', $html);
        }

        public function testExpiredTimeAndHydroponicsStartFromDrawTime(): void
        {
            db_exec('UPDATE `kolhoz_user` SET `time_shmel` = 0, `hydropinics_time` = 0 WHERE `id` = 3');
            $GLOBALS['ku'] = db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
            $html = \LotteryTestHarness\draw([4 => 10, 18 => 10, 24 => 10]);
            $row = db_row('SELECT `time_shmel`, `hydropinics_time`, `hydropinics_type` FROM `kolhoz_user` WHERE `id` = 3');
            $this->assertSame($GLOBALS['time'] + 14400, (int)$row['time_shmel']);
            $this->assertSame($GLOBALS['time'] + 3600, (int)$row['hydropinics_time']);
            $this->assertSame(500, (int)$row['hydropinics_type']);
            $this->assertStringContainsString('3600</span>', $html);
        }

        public function testTimePrizePreservesNewerDatabaseValue(): void
        {
            $base = time() + 7200;
            db_exec('UPDATE `kolhoz_user` SET `time_drakon` = ? WHERE `id` = 3', [$base]);
            \LotteryTestHarness\draw([20 => 10]);
            $this->assertSame($base + 3600, (int)db_val('SELECT `time_drakon` FROM `kolhoz_user` WHERE `id` = 3'));
        }

        public function testFinalPetgroundWithAnimalIsDisplayed(): void
        {
            db_exec('DELETE FROM `kolhoz_petground` WHERE `id_user` = 3');
            for ($i = 0; $i < 24; $i++) db_exec('INSERT INTO `kolhoz_petground` (`id_user`) VALUES (3)');
            $html = \LotteryTestHarness\draw([7 => 5]);
            $this->assertSame('25', test_amount(db_val('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = 3')));
            $this->assertStringContainsString('Новый загон с животным', $html);
        }
    }
}
