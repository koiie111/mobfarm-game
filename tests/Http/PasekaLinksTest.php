<?php

final class PasekaLinksTest extends HttpTestCase
{
    private function actionLink(string $action): string
    {
        $body = $this->get('?paseka', false)['body'];
        self::assertSame(1, preg_match('~href="(\?paseka&' . $action . '=\d+&once=[a-f0-9]{64}&t=[a-f0-9]{64})"~', $body, $match));
        return html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function testHiveActionsFollowRenderedLinks(): void
    {
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['level'=>200, 'paseka_time'=>time()+86400, 'rubies'=>1000, 'med'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        self::db()->query('DELETE FROM kolhoz_paseka_belts WHERE id_user=3');
        self::db()->query('INSERT INTO kolhoz_paseka_belts (id_user) VALUES (3)');
        $id = (int)$this->dbValue('SELECT id FROM kolhoz_paseka_belts WHERE id_user=3');

        $this->get($this->actionLink('product'));
        self::assertSame(1, (int)$this->dbValue('SELECT product FROM kolhoz_paseka_belts WHERE id=?', [$id]));
        self::db()->execute_query('UPDATE kolhoz_paseka_belts SET start_time=? WHERE id=?', [time()-481, $id]);
        $this->get($this->actionLink('acceleration'));
        self::assertSame(1, (int)$this->dbValue('SELECT acceleration FROM kolhoz_paseka_belts WHERE id=?', [$id]));
        self::db()->execute_query('UPDATE kolhoz_paseka_belts SET end_time=? WHERE id=?', [time()-1, $id]);
        $this->get($this->actionLink('extraction'));
        self::assertSame(0, (int)$this->dbValue('SELECT product FROM kolhoz_paseka_belts WHERE id=?', [$id]));
        self::assertSame(1, (int)$this->user('t_mid')['med']);
    }
}
