<?php

final class MailRetentionHttpTest extends HttpTestCase
{
    public function testCronCannotBeInvokedOverHttp(): void
    {
        $this->dbExec("INSERT INTO kolhoz_mail (id_user,id_kont,msg,time,type,`read`) VALUES (3,0,'Тест',1,'to','1')");
        $this->assertSame(403, $this->get('_cron/mail_retention.php')['code']);
        $this->assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_mail'));
    }
}
