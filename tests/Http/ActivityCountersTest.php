<?php

final class ActivityCountersTest extends HttpTestCase
{
    protected function setUp(): void { self::resetDb(); }

    public function testRealPlantingAddsDailyExperience(): void
    {
        $this->loginAs('t_novice');
        $page = $this->get('?myfarm&seat=1')['body'];
        preg_match("~href=['\"](\\?myfarm&seat=1&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~", $page, $link);
        self::assertNotEmpty($link);
        $response = $this->get($link[1]);
        self::assertSame(200, $response['code']);
        self::assertSame('5', (string)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id=1'));
        self::assertGreaterThan(0, (float)$this->dbValue('SELECT day_rating FROM kolhoz_user WHERE id=2'));
    }

    public function testRealForumCommentIncrementsCounter(): void
    {
        $this->dbExec("INSERT INTO kolhoz_forum (type,name,visit,locked,admod) VALUES ('razdel','Раздел','','0','0')");
        $section = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (type,name,mother,visit,time,time_obnov) VALUES ('tema','Тема',?,'',1,1)", [$section]);
        $topic = (int)self::db()->insert_id;
        $this->loginAs('t_mid');
        $this->post('?forum=' . $topic . '&add=ok', ['msg' => 'Анонимный комментарий', 'once' => $this->forumReplyOnce($topic)]);
        self::assertSame('1', (string)$this->dbValue('SELECT forumpost FROM kolhoz_user WHERE id=3'));
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE type='komm' AND mother=? AND id_user=3", [$topic]));
    }
}
