<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class ModerationRedirectIsolationTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_admin');
    }

    public static function modules(): array
    {
        return [['kolhoz_tikets','?tikets&id=%d&deltikets=%d'], ['kolhoz_jalob','?jalob&go=%d&deletejalob=%d']];
    }

    private function rawGet(string $path): int
    {
        $ch=curl_init(TEST_BASE.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>10]);
        self::assertIsString(curl_exec($ch));
        return (int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    }

    #[DataProvider('modules')]
    public function testDeletingOneRecordDoesNotMarkAnotherAsRead(string $table, string $path): void
    {
        if ($table==='kolhoz_tikets') {
            $sql="INSERT INTO kolhoz_tikets (id_user,id_who,msg,msg_otvet,`read`) VALUES (3,0,'Вопрос','','0')";
        } else {
            $sql="INSERT INTO kolhoz_jalob (id_user,id_jalob,id_who,msg,msg_jalob,`read`) VALUES (3,4,0,'Жалоба','Сообщение','0')";
        }
        $this->dbExec($sql); $first=(int)self::db()->insert_id;
        $this->dbExec($sql); $second=(int)self::db()->insert_id;
        $path=sprintf($path,$first,$second);
        $before=self::db()->query("SELECT * FROM `$table` WHERE id=$first")->fetch_assoc();
        self::assertSame(403,$this->rawGet($path));
        self::assertSame(1,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id=?",[$second]));
        self::assertSame(302,$this->rawGet($path.'&t='.$this->csrfToken()));
        self::assertSame(0,(int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE id=?",[$second]));
        self::assertSame($before,self::db()->query("SELECT * FROM `$table` WHERE id=$first")->fetch_assoc());
    }
}
