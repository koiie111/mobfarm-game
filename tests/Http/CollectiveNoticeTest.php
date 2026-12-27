<?php

final class CollectiveNoticeTest extends HttpTestCase
{
    public function testNoticeIsSavedShownAndRestrictedToLeaders(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->assertStringContainsString("name='titleText'", $this->get('?mycollective&titleText', false)['body']);
        $this->post('?mycollective&titleText', ['titleText'=>'Тестовое объявление'], false);
        $row=self::db()->query('SELECT titleText,titleText_user FROM kolhoz_collective WHERE id=1')->fetch_assoc();
        $this->assertSame('Тестовое объявление', $row['titleText']);
        $this->assertSame('3', (string)$row['titleText_user']);
        $this->assertStringContainsString('Тестовое объявление', $this->get('?mycollective', false)['body']);
        $this->newSession();
        $this->loginAs('t_rich');
        $this->post('?mycollective&titleText', ['titleText'=>'Не должно сохраниться'], false);
        $this->assertSame('Тестовое объявление', self::db()->query('SELECT titleText FROM kolhoz_collective WHERE id=1')->fetch_row()[0]);
    }
}
