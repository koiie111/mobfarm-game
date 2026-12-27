<?php

final class RatingPaginationTest extends HttpTestCase
{
    public function testDeepPageKeepsOrderingForEachRating(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $db = self::db();
        $digits = '(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9)';
        self::assertTrue($db->query("INSERT INTO kolhoz_user (nick,level,rating,dostig,tehnika,almaz,password,status) SELECT CONCAT('db05web',n), MOD(n,13), MOD(n,7), MOD(n,11), MOD(n,17), MOD(n,19), '', '0' FROM (SELECT 1+a.n+10*b.n+100*c.n+1000*d.n n FROM $digits a CROSS JOIN $digits b CROSS JOIN $digits c CROSS JOIN $digits d) seq WHERE n<=1500"));
        foreach (['level'=>'', 'dostig'=>'&dost', 'tehnika'=>'&teh', 'almaz'=>'&al'] as $sort=>$suffix) {
            $expected = $db->query("SELECT id FROM kolhoz_user ORDER BY `$sort` DESC, rating DESC, id ASC LIMIT 990,10")->fetch_all(MYSQLI_ASSOC);
            $response = $this->get('?rating&page=100'.$suffix, false);
            self::assertSame(200, $response['code']);
            $list = explode('<h3>Рейтинг по:', $response['body'], 2)[0];
            preg_match_all("/href='\\?user=([0-9]+)'/", $list, $ids);
            self::assertSame(array_map('strval', array_column($expected, 'id')), $ids[1], $sort);
        }
    }
}
