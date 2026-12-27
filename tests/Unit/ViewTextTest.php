<?php
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/inc/lib/view.php';

final class ViewTextTest extends TestCase
{
    public function testFeedbackAndPaginationEscapeTheirArguments(): void
    {
        ob_start();
        err_game('А & Б');
        msg_game('А & Б');
        str('?forum=1&', 3, 2);
        $html = ob_get_clean();
        self::assertSame(2, substr_count($html, 'А &amp; Б'));
        self::assertStringContainsString('href="?forum=1&amp;page=1"', $html);
    }
}
