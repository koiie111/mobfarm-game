<?php
// Основные страницы открываются без ошибок PHP под разными игроками (характеризация).

use PHPUnit\Framework\Attributes\DataProvider;

final class PagesTest extends HttpTestCase
{
    public static function pages(): array
    {
        $pages = [
            '?myfarm', '?mypetfarm', '?mytreefarm', '?mycellar', '?myhouse', '?warehouse',
            '?shop', '?mycollective', '?chat', '?forum', '?mail', '?rating', '?lottery',
            '?help=plants', '?help=animals', '?help=soils', '?help=trees', '?help=fishs', '?help=works',
            '?buy_plant', '?mysetting', '?center',
        ];
        $out = [];
        foreach ($pages as $p) {
            $out[$p] = [$p];
        }
        return $out;
    }

    #[DataProvider('pages')]
    public function testPageOpensAsMidPlayer(string $path): void
    {
        $this->loginAs('t_mid');
        $r = $this->get($path);
        $this->assertSame(200, $r['code']);
        $this->assertNotSame('', trim($r['body']));
        $this->assertStringNotContainsString('name="password"', $r['body'], 'страница не должна выкидывать на форму входа');
    }

    public function testProfileOfAnotherPlayer(): void
    {
        $this->loginAs('t_mid');
        $r = $this->get('?user=' . $this->user('t_rich')['id']);
        $this->assertSame(200, $r['code']);
        $this->assertStringContainsString('t_rich', $r['body']);
    }

    public function testNoviceAndRichOpenFarm(): void
    {
        foreach (['t_novice', 't_rich'] as $nick) {
            $this->loginAs($nick);
            $this->assertSame(200, $this->get('?myfarm')['code'], $nick);
            $this->get('?mypetfarm');
            $this->get('?warehouse');
        }
    }
}
