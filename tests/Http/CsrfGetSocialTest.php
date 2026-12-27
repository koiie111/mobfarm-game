<?php
// SEC-05.11: действия почты, подарков, друзей и чёрного списка требуют токен сессии.

final class CsrfGetSocialTest extends HttpTestCase
{
    private int $me;
    private int $other;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['money' => 1000000]);
        $this->loginAs('t_novice');
        $this->me = (int)$this->user('t_novice')['id'];
        $this->other = (int)$this->user('t_rich')['id'];
    }

    private function token(): string
    {
        return '&t=' . $this->csrfToken();
    }

    private function rows(string $table, string $where = '1'): int
    {
        return (int)$this->dbValue("SELECT COUNT(*) FROM `$table` WHERE $where");
    }

    /** Запрос без токена и с неверным токеном даёт 403, и состояние не меняется. */
    private function reject(string $path, string $table, string $where = '1'): void
    {
        $before = $this->rows($table, $where);
        foreach (['', '&t=wrong'] as $token) {
            $this->assertSame(403, $this->get($path . $token, false)['code'], $path);
            $this->assertSame($before, $this->rows($table, $where), $path);
        }
    }

    private function mail(int $user, string $read = '0'): int
    {
        self::db()->query("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES ($user, {$this->other}, 1, 'привет', '$read', 'to')");
        return (int)self::db()->insert_id;
    }

    public function testMailReadAll(): void
    {
        $this->mail($this->me);
        $path = '?mail&read_all';
        $this->assertMatchesRegularExpression('/mail&read_all&t=[a-f0-9]{64}/', $this->get('?mail')['body']);
        $this->reject($path, 'kolhoz_mail', "`read` = '0'");
        $this->get($path . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_mail', "`read` = '0'"));
    }

    public function testMailDelAll(): void
    {
        $this->mail($this->me, '1');
        $this->get('?mail&del_all');
        $this->reject('?mail&del_all&ok', 'kolhoz_mail');
        $body = $this->get('?mail&del_all')['body'];
        $this->assertMatchesRegularExpression('/mail&del_all&ok&t=[a-f0-9]{64}/', $this->decodedLinks($body));
        $this->get('?mail&del_all&ok' . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_mail', "id_user = {$this->me}"));
    }

    public function testMailDel(): void
    {
        $id = $this->mail($this->me);
        $this->assertMatchesRegularExpression('/mail&del=' . $id . '&t=[a-f0-9]{64}/', $this->get("?mail&msg=$id")['body']);
        $this->reject("?mail&del=$id", 'kolhoz_mail');
        $this->get("?mail&del=$id" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_mail', "id = $id"));
    }

    public function testMailComplaintGo(): void
    {
        $id = $this->mail($this->me);
        $this->reject("?mail&msg=$id&jalobgo&go", 'kolhoz_jalob');
        $this->post("?mail&msg=$id&jalobgo&go", ['msggo' => 'спам']);
        $this->assertSame(1, $this->rows('kolhoz_jalob'));
        $row = self::db()->query('SELECT id_user,id_jalob,id_who,msg,msg_jalob,`read` FROM kolhoz_jalob')->fetch_assoc();
        $this->assertSame((string)$this->me, (string)$row['id_user']);
        $this->assertSame((string)$this->other, (string)$row['id_jalob']);
        $this->assertSame('0', (string)$row['id_who']);
        $this->assertSame('спам', $row['msg']);
        $this->assertSame('привет', $row['msg_jalob']);
        $this->assertSame('0', (string)$row['read']);
    }

    public function testUnreadMailComplaintIsNotLostBeforeRedirect(): void
    {
        $token = $this->csrfToken();
        $id = $this->mail($this->me);
        $ch = curl_init(TEST_BASE."/?mail&msg=$id&jalobgo&go");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_COOKIEFILE=>$this->jar(), CURLOPT_COOKIEJAR=>$this->jar(), CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>http_build_query(['t'=>$token,'msggo'=>'спам'])]);
        $raw = curl_exec($ch);
        self::assertIsString($raw);
        self::assertSame(302, curl_getinfo($ch, CURLINFO_HTTP_CODE));
        unset($ch);
        self::assertSame(1, $this->rows('kolhoz_jalob'));
        self::assertSame(1, $this->rows('kolhoz_mail', "id = $id AND `read` = '1'"));
        self::assertStringNotContainsString('Просмотр сообщения', $raw);
    }

    public function testGiftPurchaseByGetRejected(): void
    {
        $path = "?presents={$this->other}&do&cat=2&gift=3&ok";
        $this->reject($path, 'kolhoz_gifts');
        $money = (int)$this->user('t_novice')['money'];
        $form=$this->get(substr($path,0,-3))['body'];
        preg_match("~name=['\"]once['\"] value=['\"]([a-f0-9]{64})['\"]~",$form,$token);
        $this->assertNotEmpty($token);
        $this->post($path, ['msg' => 'держи', 'once'=>$token[1]]);
        $this->assertSame(1, $this->rows('kolhoz_gifts'));
        $this->assertSame($money - 10, (int)$this->user('t_novice')['money']);
    }

    public function testGiftDeleteByOwnerNeedsToken(): void
    {
        self::db()->query("INSERT INTO kolhoz_gifts (id_user, id_kont, id_gift, time, msg) VALUES ({$this->me}, {$this->other}, 3, 1, '')");
        $id = (int)self::db()->insert_id;
        $this->assertMatchesRegularExpression('/presents=' . $this->me . '&del=' . $id . '&t=[a-f0-9]{64}/', $this->get("?presents={$this->me}")['body']);
        $this->reject("?presents={$this->me}&del=$id", 'kolhoz_gifts');
        $this->get("?presents={$this->me}&del=$id" . $this->token());
        $this->assertSame(0, $this->rows('kolhoz_gifts'));
    }

    public function testFriendAndBlacklistToggleFromCommunication(): void
    {
        $o = $this->other;
        $body = $this->get("?communication=$o")['body'];
        $this->assertMatchesRegularExpression('/communication=' . $o . '&friend&t=[a-f0-9]{64}/', $body);
        $this->assertMatchesRegularExpression('/communication=' . $o . '&blacklist&t=[a-f0-9]{64}/', $body);

        $this->reject("?communication=$o&friend", 'kolhoz_friends');
        $this->get("?communication=$o&friend" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_friends', "id_user = {$this->me} AND id_ank = $o"));

        $this->reject("?communication=$o&blacklist", 'kolhoz_blacklist');
        $this->get("?communication=$o&blacklist" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_blacklist', "id_user = {$this->me} AND id_ank = $o"));
        $this->assertSame(0, $this->rows('kolhoz_friends'));
    }

    public function testFriendsPageBlacklistLink(): void
    {
        $o = $this->other;
        self::db()->query("INSERT INTO kolhoz_friends (id_user, id_ank) VALUES ({$this->me}, $o)");
        $this->assertMatchesRegularExpression('/friends&blacklist=' . $o . '&t=[a-f0-9]{64}/', $this->get('?friends')['body']);
        $this->reject("?friends&blacklist=$o", 'kolhoz_blacklist');
        $this->assertSame(1, $this->rows('kolhoz_friends'));
        $this->get("?friends&blacklist=$o" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_blacklist'));
        $this->assertSame(0, $this->rows('kolhoz_friends'));
    }

    public function testBlacklistPageFriendLink(): void
    {
        $o = $this->other;
        self::db()->query("INSERT INTO kolhoz_blacklist (id_user, id_ank) VALUES ({$this->me}, $o)");
        $this->assertMatchesRegularExpression('/blacklist&friend=' . $o . '&t=[a-f0-9]{64}/', $this->get('?blacklist')['body']);
        $this->reject("?blacklist&friend=$o", 'kolhoz_friends');
        $this->get("?blacklist&friend=$o" . $this->token());
        $this->assertSame(1, $this->rows('kolhoz_friends'));
        $this->assertSame(0, $this->rows('kolhoz_blacklist'));
    }
}
