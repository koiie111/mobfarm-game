<?php
// Снапшоты HTML ключевых страниц (F-06): ловят случайные изменения вывода при рефакторинге.
// SNAPSHOT_UPDATE=1 (make snapshots) — перезаписать эталоны; без него (make snapshots-check) — сравнить.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('snapshot')]
final class SnapshotTest extends HttpTestCase
{
    private const DIR = __DIR__ . '/../snapshots';

    private const PAGES = [
        'myfarm' => '?myfarm', 'mypetfarm' => '?mypetfarm', 'mytreefarm' => '?mytreefarm',
        'mycellar' => '?mycellar', 'myhouse' => '?myhouse', 'warehouse' => '?warehouse',
        'shop' => '?shop', 'mycollective' => '?mycollective', 'chat' => '?chat',
        'forum' => '?forum', 'mail' => '?mail', 'rating' => '?rating', 'lottery' => '?lottery',
        'help_plants' => '?help=plants', 'help_animals' => '?help=animals', 'help_soils' => '?help=soils',
        'help_trees' => '?help=trees', 'help_fishs' => '?help=fishs', 'help_works' => '?help=works',
        'buy_plant' => '?buy_plant', 'mysetting' => '?mysetting', 'center' => '?center',
        'market' => '?market', 'friends' => '?friends', 'online' => '?online', 'quest' => '?quest',
        'rules' => '?rules', 'smiles' => '?smiles', 'technics' => '?technics', 'zags' => '?zags',
    ];

    public static function pages(): array
    {
        $out = [];
        foreach (['t_mid', 't_rich'] as $nick) {
            foreach (self::PAGES as $name => $path) {
                $out["$nick/$name"] = [$nick, $name, $path];
            }
        }
        // профиль чужого игрока: id из фикстуры (t_admin=1, t_novice=2, t_mid=3, t_rich=4)
        $out['t_mid/user_rich'] = ['t_mid', 'user_rich', '?user=4'];
        $out['t_rich/user_mid'] = ['t_rich', 'user_mid', '?user=3'];
        return $out;
    }

    /** Перед каждой страницей — чистая фикстура: «тик» садовника у t_mid меняет состояние на любом запросе. */
    protected function setUp(): void
    {
        self::resetDb();
    }

    #[DataProvider('pages')]
    public function testSnapshot(string $nick, string $name, string $path): void
    {
        $this->loginAs($nick);
        $r = $this->get($path);
        $this->assertSame(200, $r['code'], "$nick $path");
        $html = self::normalize($r['body']);
        $file = self::DIR . "/$nick/$name.html";
        if (getenv('SNAPSHOT_UPDATE')) {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0777, true);
            }
            file_put_contents($file, $html);
            $this->addToAssertionCount(1);
            return;
        }
        $this->assertFileExists($file, 'нет снапшота: выполните make snapshots');
        $this->assertSame(file_get_contents($file), $html, "$nick $path: вывод изменился (make snapshots-check показывает diff)");
    }

    /** Убираем всё, что меняется от запуска к запуску. */
    public static function normalize(string $html): string
    {
        $html = str_replace("\r\n", "\n", $html);
        // Значение параметра зависит только от содержимого CSS, проверяем его отдельно.
        $html = preg_replace('/href="main\.css\?v=[0-9a-f]{12}"/', 'href="main.css"', $html);
        // passgen()-хвосты и случайные параметры в ссылках
        $html = preg_replace('/([?&](?:reflesh|rand|r|random|rnd|t|time|nocache|_)=)[A-Za-z0-9._-]+/', '$1X', $html);
        $html = preg_replace('/&amp;[A-Za-z0-9]{8}(?=["\'&])/', '&amp;PASSGEN', $html);
        $html = preg_replace('/&[A-Za-z0-9]{8}(?=["\'&])/', '&PASSGEN', $html);
        // время генерации страницы, число запросов и т.п.
        $html = preg_replace('/(Генерация|Время генерации|Страница сгенерирована)[^<]*/u', '$1 X', $html);
        // Случайное значение одноразового токена; наличие параметра остаётся в снимке.
        $html = preg_replace('/([?&]once=)[a-f0-9]{64}(?=[&\"\']|$)/', '$1X', $html);
        $html = preg_replace('/(name=[\"\']once[\"] value=[\"\'])[a-f0-9]{64}([\"\'])/', '$1X$2', $html);
        // CSRF-токены (после SEC-05)
        $html = preg_replace('/(name="t" value=")[^"]*/', '$1X', $html);
        $html = preg_replace('/([?&]t=)[a-f0-9]{16,}/', '$1X', $html);
        // Совместимые поля mdp больше не зависят от пароля (SEC-02).
        $html = preg_replace('/(name="mdp" value=")[^"]*/', '$1X', $html);
        $html = preg_replace('/([?&]outlogin=)[a-f0-9]+/', '$1X', $html);
        // Календарный бонус меняет только иконку опыта в подвале.
        $html = str_replace('images/icons/doubleexp.png', 'images/icons/experience.png', $html);
        // относительное время: «через 3 ч 12 мин», «5 мин. назад», «Сегодня в 12:34», даты
        $html = preg_replace('/\b\d{1,2}:\d{2}(:\d{2})?\b/', 'HH:MM', $html);
        $html = preg_replace('/\b\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}\b/', 'DD.MM.YYYY', $html);
        $html = preg_replace('/\d+\s*(?:дн\.?|д\.?|ч\.?|час\w*|мин\.?|м\.?|с\.?|сек\.?)(?=[\s<,.)])/u', 'N ед.', $html);
        // У time_left число непустых единиц меняется на границе часа/суток.
        $html = preg_replace('/N ед\.(?:\s+N ед\.)+/', 'N ед.', $html);
        return $html;
    }
}
