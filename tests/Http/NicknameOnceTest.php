<?php

final class NicknameOnceTest extends HttpTestCase
{
    public function testPaidRenameRequiresANewConfirmationForEachChange(): void
    {
        $this->loginAs('t_mid');
        $before = (int)$this->user('t_mid')['rubies'];
        $page = '?change_nickname';
        $html = $this->get($page)['body'];
        self::assertSame(1, preg_match('/name="once" value="([a-f0-9]{64})"/', $html, $token));
        $once = $token[1];
        self::assertSame(1, preg_match('/name="mdp" value="([^"]*)"/', $html, $match));
        $form = ['nick'=>'FixtureName', 'mdp'=>html_entity_decode($match[1], ENT_QUOTES), 'once'=>$once];
        $this->post($page, $form);
        $user = $this->user('FixtureName');
        self::assertSame($before - 100, (int)$user['rubies']);
        self::assertSame(409, $this->post($page, $form, false)['code']);
        self::assertSame($before - 100, (int)$this->user('FixtureName')['rubies']);
    }
}
