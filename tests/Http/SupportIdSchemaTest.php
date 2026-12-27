<?php

final class SupportIdSchemaTest extends HttpTestCase
{
    public function testNewTicketHasNumericUnassignedResponder(): void
    {
        $this->loginAs('t_mid');
        $this->post('?support', ['type'=>'3', 'text'=>'Анонимный тест']);
        $row = self::db()->query('SELECT id_user,id_who,msg,msg_otvet,`read` FROM kolhoz_tikets ORDER BY id DESC LIMIT 1')->fetch_assoc();
        self::assertNotNull($row);
        self::assertSame('3', (string)$row['id_user']);
        self::assertSame('0', (string)$row['id_who']);
        self::assertSame('0', (string)$row['read']);
        self::assertSame('', $row['msg_otvet']);
        self::assertStringContainsString('Анонимный тест', $row['msg']);
    }
}
