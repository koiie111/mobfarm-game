<?php
final class BedSoilChoicePageTest extends HttpTestCase
{
    public function testChangePagesShowAvailableAndLockedItemsForEveryFamily(): void
    {
        foreach ([
            ['myfarm','change_soil','kolhoz_soil','Удобрение',''],
            ['mycellar','change_soil2','kolhoz_soil2','Удобрение',''],
            ['f_myfarm','change_soil','kolhoz_korm','подкормку','korm'],
        ] as [$route,$action,$table,$heading,$image]) {
            self::resetDb(); $this->newSession();
            $items=self::db()->query("SELECT id FROM `$table` ORDER BY id LIMIT 2")->fetch_all(MYSQLI_ASSOC);
            self::assertCount(2,$items);
            $available=(int)$items[0]['id']; $locked=(int)$items[1]['id'];
            $this->dbExec("UPDATE `$table` SET name=?,level=1,cena=17,rating=2,time=600 WHERE id=?",['Тестовый выбор',$available]);
            $this->dbExec("UPDATE `$table` SET name=?,level=100 WHERE id=?",['Тестовый уровень',$locked]);
            $this->setUser('t_mid',['level'=>99]); $this->loginAs('t_mid');
            $response=$this->get('?'.$route.'&'.$action,false);
            self::assertSame(200,$response['code']); $body=$response['body'];
            self::assertStringContainsString('Выбери '.$heading,$body);
            self::assertStringContainsString('images/soils/'.$image.$available.'.png',$body);
            self::assertStringContainsString('Тестовый выбор',$body);
            self::assertStringContainsString('Тестовый уровень',$body);
            self::assertStringContainsString('доступно с 100 уровня',$body);
            self::assertMatchesRegularExpression('~'.preg_quote('?'.$route.'&'.$action.'&select='.$available,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64}~',$body);
            self::assertStringNotContainsString('?'.$route.'&'.$action.'&select='.$locked,$body);
        }
    }
}
