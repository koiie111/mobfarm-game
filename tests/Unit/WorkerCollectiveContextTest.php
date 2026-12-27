<?php
require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/functions.php';
require_once __DIR__.'/../../inc/lib/worker_field.php';

final class WorkerCollectiveContextTest extends \PHPUnit\Framework\TestCase
{
    public function testWateringCreditsEachExplicitMemberInEitherOrder(): void
    {
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, gardener INT, garden_time INT, rating VARCHAR(100), vodoley INT) ENGINE=InnoDB');
        db_exec("CREATE TEMPORARY TABLE kolhoz_ground (id INT PRIMARY KEY, id_user INT, id_plant INT, soil ENUM('0','1'), time INT, time_water INT, time_soil INT) ENGINE=InnoDB");
        db_exec('CREATE TEMPORARY TABLE kolhoz_collective (id INT PRIMARY KEY, rating DECIMAL(65,6)) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE kolhoz_collective_user (id INT PRIMARY KEY, id_user INT, id_collective INT, rating DECIMAL(65,6)) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE kolhoz_collective_rating (id INT AUTO_INCREMENT PRIMARY KEY, id_user INT, id_collective INT, count DECIMAL(65,6), time INT) ENGINE=InnoDB');
        try {
            db_exec("INSERT INTO kolhoz_user VALUES (3,1,500,'100',0),(6,1,500,'200',0)");
            db_exec("INSERT INTO kolhoz_ground VALUES (1,3,1,'1',400,0,0),(2,6,1,'1',400,0,0)");
            db_exec('INSERT INTO kolhoz_collective VALUES (1,100),(4,500)');
            db_exec('INSERT INTO kolhoz_collective_user VALUES (2,3,1,20),(5,6,4,50)');
            $GLOBALS['ku']=['id'=>999,'rating'=>'77'];
            $GLOBALS['mc']=['id'=>999,'rating'=>'88'];
            $GLOBALS['mcu']=['id'=>999,'rating'=>'99'];
            $ctA=['id'=>1,'rating'=>'100']; $memberA=['id'=>2,'rating'=>'20'];
            $ctB=['id'=>4,'rating'=>'500']; $memberB=['id'=>5,'rating'=>'50'];
            foreach ([[3,6],[6,3]] as $order) {
                db_exec('UPDATE kolhoz_ground SET time=400,time_water=0');
                foreach ($order as $uid) {
                    $credit=$uid===3
                        ? static function ($amount) use (&$ctA,&$memberA): void { collective_rating_credit_context($amount,3,$ctA,$memberA,100); }
                        : static function ($amount) use (&$ctB,&$memberB): void { collective_rating_credit_context($amount,6,$ctB,$memberB,100); };
                    self::assertSame([true,'5'],worker_field_water($uid,'kolhoz_ground','gardener',1,5,60,0,100,$credit));
                }
            }
            self::assertSame('116.000000',$ctA['rating']); self::assertSame('36.000000',$memberA['rating']);
            self::assertSame('516.000000',$ctB['rating']); self::assertSame('66.000000',$memberB['rating']);
            self::assertSame('2',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=1'));
            self::assertSame('2',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=6 AND id_collective=4'));
            self::assertSame('77',$GLOBALS['ku']['rating']); self::assertSame('88',$GLOBALS['mc']['rating']); self::assertSame('99',$GLOBALS['mcu']['rating']);
        } finally {
            unset($GLOBALS['ku'],$GLOBALS['mc'],$GLOBALS['mcu']);
            db_exec('DROP TEMPORARY TABLE kolhoz_collective_rating,kolhoz_collective_user,kolhoz_collective,kolhoz_ground,kolhoz_user');
        }
    }
}
