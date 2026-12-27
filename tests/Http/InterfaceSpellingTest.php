<?php

final class InterfaceSpellingTest extends HttpTestCase
{
    public function testForumRulesReferToTheRelevantSections(): void
    {
        $this->loginAs('t_mid');
        $rules = $this->get('?rules');
        self::assertSame(200, $rules['code']);
        self::assertStringContainsString('в соответствующих разделах', $rules['body']);
    }
}
