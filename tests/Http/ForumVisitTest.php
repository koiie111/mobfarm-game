<?php

final class ForumVisitTest extends HttpTestCase
{
    /** @return array{section:int,topic:int} */
    private function createTopic(string $name = 'Тема', int $section = 0): array
    {
        if ($section === 0) {
            $this->dbExec("INSERT INTO kolhoz_forum (type,name,visit,locked,admod) VALUES ('razdel','Раздел','','0','0')");
            $section = (int)self::db()->insert_id;
        }
        $this->dbExec("INSERT INTO kolhoz_forum (type,name,mother,visit,time,time_obnov) VALUES ('tema',?,?,'',1,1)", [$name, $section]);
        $topic = (int)self::db()->insert_id;
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',?,3,'Начало',1)", [$topic]);
        return ['section' => $section, 'topic' => $topic];
    }

    private function mark(int $forumId, int $userId): void
    {
        $this->dbExec('INSERT INTO kolhoz_forum_visit (id_forum,id_user) VALUES (?,?)', [$forumId, $userId]);
    }

    public function testVisitDistinguishes3From13AndRewardsOnlyOnce(): void
    {
        $ids = $this->createTopic();
        $this->mark($ids['topic'], 13);
        $this->setUser('t_mid', ['rubies' => '100']);
        $this->loginAs('t_mid');
        self::assertStringContainsString('forum_topic_new.png', $this->get('?forum=' . $ids['section'])['body']);
        $this->get('?forum=' . $ids['topic']);
        self::assertSame('101', (string)$this->user('t_mid')['rubies']);
        $this->get('?forum=' . $ids['topic']);
        self::assertSame('101', (string)$this->user('t_mid')['rubies']);
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=? AND id_user IN (3,13)', [$ids['topic']]));
        self::assertStringNotContainsString('forum_topic_new.png', $this->get('?forum=' . $ids['section'])['body']);
    }

    public function testMarkAllReadPreservesOtherReadersAcrossPages(): void
    {
        $first = $this->createTopic('Первая');
        $second = $this->createTopic('Вторая', $first['section']);
        $this->mark($first['topic'], 13);
        $this->mark($second['topic'], 14);
        for ($i=0; $i<10; $i++) $this->createTopic('Ещё ' . $i, $first['section']);
        $this->loginAs('t_mid');
        $this->get('?forum=' . $first['section']);
        $this->get('?forum=' . $first['section'] . '&proshit&t=' . $this->csrfToken());
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE (id_forum=? AND id_user=13) OR (id_forum=? AND id_user=14)', [$first['topic'], $second['topic']]));
        self::assertSame(12, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum_visit v JOIN kolhoz_forum f ON f.id=v.id_forum WHERE f.mother=? AND f.type='tema' AND v.id_user=3", [$first['section']]));
    }

    public function testReplyResetsTopicAndSectionToAuthor(): void
    {
        $ids = $this->createTopic();
        foreach ([$ids['section'], $ids['topic']] as $id) {
            $this->mark($id, 3);
            $this->mark($id, 13);
        }
        $this->loginAs('t_mid');
        $this->post('?forum=' . $ids['topic'] . '&add=ok', ['msg' => 'Ответ', 'once' => $this->forumReplyOnce($ids['topic'])]);
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum IN (?,?) AND id_user=3', [$ids['section'], $ids['topic']]));
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum IN (?,?) AND id_user=13', [$ids['section'], $ids['topic']]));
        self::assertSame('', (string)$this->dbValue('SELECT visit FROM kolhoz_forum WHERE id=?', [$ids['topic']]));
    }

    public function testCreatingTopicMarksSectionUnreadForOthers(): void
    {
        $ids = $this->createTopic();
        $this->mark($ids['section'], 13);
        $this->loginAs('t_mid');
        $this->post('?forum=' . $ids['section'] . '&add=ok', ['name' => 'Новая тема', 'msg' => 'Сообщение']);
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=? AND id_user=13', [$ids['section']]));
        self::assertSame(1, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_forum WHERE type='tema' AND mother=? AND name='Новая тема'", [$ids['section']]));
    }

    public function testEditingTopicResetsBothListsToModerator(): void
    {
        $ids = $this->createTopic();
        $this->mark($ids['section'], 13);
        $this->mark($ids['topic'], 13);
        $this->loginAs('t_admin');
        $this->post('?forum=' . $ids['topic'] . '&edit=ok', ['name' => 'Правка', 'msg' => 'Исправлено']);
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum IN (?,?) AND id_user=1', [$ids['section'], $ids['topic']]));
        self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum IN (?,?) AND id_user=13', [$ids['section'], $ids['topic']]));
    }

    public function testDeletedForumCascadesVisitRows(): void
    {
        $ids = $this->createTopic();
        $this->mark($ids['topic'], 13);
        self::db()->query('SET FOREIGN_KEY_CHECKS=1');
        try {
            $this->dbExec('DELETE FROM kolhoz_forum WHERE id=?', [$ids['topic']]);
            self::assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_forum_visit WHERE id_forum=?', [$ids['topic']]));
        } finally {
            self::db()->query('SET FOREIGN_KEY_CHECKS=0');
        }
    }
}
