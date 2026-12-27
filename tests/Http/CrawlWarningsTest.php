<?php

final class CrawlWarningsTest extends HttpTestCase
{
    public function testMissingReplyRecipientAndCellarRecipeList(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['status'=>3, 'dostup'=>1, 'last_plant2'=>0]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,visit,locked,admod) VALUES (9001,'razdel','Раздел','','0','0')");
        $this->dbExec("INSERT INTO kolhoz_forum (id,type,name,mother,visit,time,time_obnov,locked) VALUES (9002,'tema','Тема',9001,'',1,1,'1')");
        $this->dbExec("INSERT INTO kolhoz_forum (type,mother,id_user,msg,time) VALUES ('komm',9002,3,'Начало',1)");
        $this->loginAs('t_mid');
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log) {
            clearstatcache(true, $log);
            $offset = filesize($log);
        }
        foreach (['?jalob', '?tikets', '?chat'] as $path) {
            self::assertSame(200, $this->get($path)['code']);
        }
        $page = $this->get('?forum=9002&otv=999999');
        self::assertStringContainsString("name='msg'", $page['body']);
        self::assertStringNotContainsString("&otv='", $page['body']);
        $page = $this->get('?mycellar&seat_all2');
        self::assertStringContainsString('Время до удобрения', $page['body']);
        if ($log) {
            $tail = file_get_contents($log, false, null, $offset);
            self::assertIsString($tail);
            self::assertDoesNotMatchRegularExpression('~"kind":"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
        }
    }

    public function testRepeatedVisitsAndIncompleteInputs(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM oxota WHERE ids = 3');
        $this->dbExec("UPDATE kolhoz_collective_gos SET id_plant = 999999 WHERE active = '1'");
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log) {
            clearstatcache(true, $log);
            $offset = filesize($log);
        }
        foreach (['?shop=trofim', '?ohota_index', '?collective=1&selsovet&write', '?gos'] as $path) {
            $page = $this->get($path);
            self::assertSame(200, $page['code'], $path);
        }
        self::assertStringContainsString('Неизвестное растение', $page['body']);
        self::assertStringNotContainsString('Принять'."\n".'участие', $page['body']);
        $response = $this->post('?anketa', [
            'name'=>'', 'city'=>'', 'contacts'=>'', 'date'=>'11', 'mdp'=>$this->csrfToken(),
        ]);
        self::assertStringContainsString('Дата рождения должна быть', $response['body']);
        // Периодическое обновление техники выполняется с 25-го показа подвала.
        for ($i = 0; $i < 25; ++$i) {
            self::assertSame(200, $this->get('?settings')['code']);
        }
        if ($log) {
            $tail = file_get_contents($log, false, null, $offset);
            self::assertIsString($tail);
            self::assertDoesNotMatchRegularExpression('~"kind":"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
        }
    }
}
