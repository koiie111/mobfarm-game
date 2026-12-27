<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/csrf.php';
require_once __DIR__ . '/../../inc/functions.php';

final class ConfirmationLinkTest extends TestCase
{
    private function render(string $yes, string $no = '?back'): string
    {
        ob_start();
        podtv($yes, $no);
        return ob_get_clean();
    }

    public function testLocalLinkGetsTokenBeforeFragmentAndPreservesOnce(): void
    {
        $_SESSION = [];
        $token = csrf_token();
        $html = $this->render('?shop=x&ok&once=abc#part');
        self::assertStringContainsString('href="?shop=x&amp;ok&amp;once=abc&amp;t='.$token.'#part"', $html);
        self::assertStringContainsString('Да, подтверждаю', $html);
        self::assertStringContainsString('Нет, отказываюсь', $html);
    }

    public function testExistingTokenIsNotDuplicated(): void
    {
        $_SESSION = [];
        $token = csrf_token();
        $html = $this->render('?shop=x&ok&t='.$token.'&once=abc#part');
        self::assertStringContainsString('href="?shop=x&amp;ok&amp;t='.$token.'&amp;once=abc#part"', $html);
        self::assertSame(1, substr_count($html, 't='.$token));
    }

    public function testExternalLinksReceiveNoTokenAndQuotesAreEscaped(): void
    {
        $_SESSION = [];
        $token = csrf_token();
        $html = $this->render('https://example.test/?q="test"', '?back&value="test"');
        self::assertStringNotContainsString($token, $html);
        self::assertStringContainsString('href="https://example.test/?q=&quot;test&quot;"', $html);
        self::assertStringContainsString('href="?back&amp;value=&quot;test&quot;"', $html);
    }
    public function testAmbiguousBareParameterIsEscaped(): void
    {
        $_SESSION = [];
        $token = csrf_token();
        $html = $this->render('?page&copy#part');
        self::assertStringContainsString('href="?page&amp;copy&amp;t='.$token.'#part"', $html);
    }

}
