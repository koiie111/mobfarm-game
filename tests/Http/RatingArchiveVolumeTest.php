<?php

require_once __DIR__.'/../../inc/lib/collective_archive.php';

final class RatingArchiveVolumeTest extends HttpTestCase
{
    public function testDailyArchivePreservesTotalAndRecentEvents(): void
    {
        $db = self::db();
        $mode = (new mysqli_driver())->report_mode;
        try {
            $day = intdiv(time(), 86400) * 86400;
            $db->execute_query('INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`)
                WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM seq WHERE n<1000)
                SELECT 3, 1, ? + MOD(n,10)*86400, 2 FROM seq', [$day - 110*86400]);
            $db->execute_query('INSERT INTO kolhoz_collective_rating (id_user,id_collective,time,`count`) VALUES (3,1,?,7)', [$day]);
            $total = (string)$this->dbValue('SELECT SUM(`count`) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=1');
            $start = hrtime(true);
            $moved = compact_collective_history($db, $day);
            $elapsed = (hrtime(true)-$start)/1e6;
            self::assertSame(1000, $moved['rating']);
            self::assertSame(10, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_rating_day WHERE id_user=3 AND id_collective=1'));
            self::assertSame($total, (string)$this->dbValue('SELECT
                (SELECT SUM(`count`) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=1) +
                (SELECT SUM(`count`) FROM kolhoz_collective_rating_day WHERE id_user=3 AND id_collective=1)'));
            self::assertSame(7, (int)$this->dbValue('SELECT `count` FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=1 AND time=?', [$day]));
            self::assertSame(0, compact_collective_history($db, $day)['rating']);
            if (getenv('PERF_REPORT') === '1') printf("1000 → 10, %.2f мс\n", $elapsed);
        } finally {
            mysqli_report($mode);
        }
    }
}
