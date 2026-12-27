<?php
// SEC-07.01: проверяем итоговый HTML письма, проходящий весь output_text().

final class BbcodeImageTest extends HttpTestCase
{
    private function render(string $text): DOMXPath
    {
        $me = (int)$this->user('t_mid')['id'];
        $other = (int)$this->user('t_rich')['id'];
        $stmt = self::db()->prepare("INSERT INTO kolhoz_mail (id_user, id_kont, time, msg, `read`, type) VALUES (?, ?, 1, ?, '0', 'to')");
        $stmt->bind_param('iis', $me, $other, $text);
        $stmt->execute();
        $id = self::db()->insert_id;
        $this->loginAs('t_mid');
        $response = $this->get('?mail&msg=' . $id);
        $this->assertSame(200, $response['code']);
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $response['body']);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return new DOMXPath($doc);
    }

    public function testRejectsUnsafeImages(): void
    {
        $urls = [
            '?mypetfarm&buy_all', '/?myfarm&harvestall', 'images/test.png',
            '//web-test/?myfarm', 'javascript:alert(1)', 'data:image/png;base64,AAAA',
            'ftp://outside.example/test.png', 'https://web-test/?myfarm',
            'http://WEB-TEST.:8089/?myfarm', 'https://web-test/?mypetfarm',
            'https://www.web-test/?myfarm', 'http://localhost:8089/?myfarm', 'http://web-test.:80/?myfarm',
            'https://outside.example@web-test/?myfarm',
            'https://outside.example\\@web-test/?myfarm',
            "https://outside.example/\nimage.png",
            'https://outside.example/" onerror="alert(1)',
            '[url=https://outside.example/test.png]test[/url]',
        ];
        $text = '<script>alert(1)</script> ' . implode(' ', array_map(fn($url) => '[img]' . $url . '[/img]', $urls));
        $xpath = $this->render($text);
        $this->assertSame(0, $xpath->query('//div[contains(@class,"title")]/p//img')->length);
        $this->assertSame(0, $xpath->query('//*[@onerror]')->length);
        $this->assertSame(0, $xpath->query('//div[contains(@class,"title")]/p//script')->length);
    }

    public function testOwnHostFollowsDeploymentAddress(): void
    {
        $this->extraHeaders = ['Host: game.example:8099'];
        $xpath = $this->render('[img]https://GAME.EXAMPLE./?myfarm[/img] [img]http://www.game.example/?myfarm[/img] [img]https://another.example/image.png[/img]');
        $images = $xpath->query('//div[contains(@class,"title")]/p//img');
        $this->assertSame(1, $images->length);
        $this->assertSame('https://another.example/image.png', $images->item(0)->getAttribute('src'));
    }

    public function testExternalImagesAndOtherFormatting(): void
    {
        $xpath = $this->render('[b]текст[/b] [IMG]https://outside.example/a.png?x=1&y=2[/IMG] [img]http://another.example.outside.example/b.png[/img]');
        $images = $xpath->query('//div[contains(@class,"title")]/p//img');
        $this->assertSame(2, $images->length);
        $this->assertSame('https://outside.example/a.png?x=1&y=2', $images->item(0)->getAttribute('src'));
        foreach ($images as $image) {
            $this->assertSame('lazy', $image->getAttribute('loading'));
            $this->assertSame('no-referrer', $image->getAttribute('referrerpolicy'));
        }
        $this->assertSame('текст', $xpath->query('//div[contains(@class,"title")]/p//b')->item(0)->textContent);
    }

    public function testColorAndSizeAreRestrictedAndUnclosedTagsStayText(): void
    {
        $xpath = $this->render('[color=red]красный[/color] [color=#abc]цвет[/color] [color=expression]опасно[/color] [size=32]крупно[/size] [size=9999]огромно[/size] [color=red]без закрытия');
        $spans = $xpath->query('//div[contains(@class,"title")]/p//span[@style]');
        $styles = [];
        foreach ($spans as $span) {
            $styles[] = $span->getAttribute('style');
        }
        $this->assertContains('color:red', $styles);
        $this->assertContains('color:#abc', $styles);
        $this->assertContains('font-size:32px;', $styles);
        $this->assertNotContains('color:expression', $styles);
        $this->assertNotContains('font-size:9999px;', $styles);
        $this->assertStringContainsString('[color=red]без закрытия', $xpath->query('//div[contains(@class,"title")]/p')->item(0)->textContent);
    }

    public function testExternalLinksUseSafeDirectUrls(): void
    {
        $xpath = $this->render('[url=https://outside.example/path?a=1&b=2]сайт[/url] https://another.example/page [url=javascript:alert(1)]опасно[/url] [url=java&#x73;cript:alert(1)]код[/url] [url=/index.php?myfarm]ферма[/url]');
        $links = $xpath->query('//div[contains(@class,"title")]/p//a');
        $this->assertSame(3, $links->length);
        $this->assertSame('https://outside.example/path?a=1&b=2', $links->item(0)->getAttribute('href'));
        $this->assertSame('nofollow noopener ugc', $links->item(0)->getAttribute('rel'));
        $this->assertSame('https://another.example/page', $links->item(1)->getAttribute('href'));
        $this->assertSame('nofollow noopener ugc', $links->item(1)->getAttribute('rel'));
        $this->assertSame('/index.php?myfarm', $links->item(2)->getAttribute('href'));
        $this->assertStringContainsString('опасно', $xpath->query('//div[contains(@class,"title")]/p')->item(0)->textContent);
    }

    public function testBackslashesAndHtmlStayLiteralInMessage(): void
    {
        $xpath = $this->render('Путь C:\\games\\farm, два слэша \\\\, <script>alert(1)</script> и "цитата"');
        $message = $xpath->query('//div[contains(@class,"title")]/p')->item(0);
        $this->assertStringContainsString('C:\\games\\farm', $message->textContent);
        $this->assertStringContainsString('два слэша \\\\', $message->textContent);
        $this->assertSame(0, $xpath->query('//div[contains(@class,"title")]/p//script')->length);
        $this->assertStringContainsString('<script>alert(1)</script>', $message->textContent);
    }
}
