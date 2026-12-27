<?php
declare(strict_types=1);
require_once __DIR__.'/soil_choice.php';
require_once __DIR__.'/pond_soil_choice.php';

/**
 * Страница выбора удобрения для техники.
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 */
function bed_change_soil(array $cfg, array $ku): void
{
    $route=$cfg['route'];
    $suffix=$cfg['suffix'];
    $action='change_soil'.$suffix;
    if (isset($_GET[$action], $_GET['once']) && !isset($_GET['select'])) { csrf_check(); http_response_code(409); return; }
    if (!isset($_GET[$route], $_GET[$action])) return;
    $pond=$cfg['pond'];
    echo $pond ? '<div class="event"><h1>Магазин подкормок</h1></div>' : '<div class="event"><h1>Магазин удобрений</h1></div>';
    echo "<div class='content'>";
    echo "<div class='content block'>";
    if (isset($_GET['select'])) {
        csrf_check();
        $ok=$pond
            ? pond_soil_choose((int)$ku['id'], (int)$_GET['select'], false, $_GET['once'] ?? null)
            : soil_choose((int)$ku['id'], $cfg['cellar'], (int)$_GET['select'], false, $_GET['once'] ?? null);
        if (!$ok) {
            if (http_response_code()!==409) echo $pond ? "<div>Выбор недоступен. <a href='?f_myfarm'>В пруды</a></div>" : "<div>Выбор недоступен. <a href='?$route'>Вернуться</a></div>";
            exit;
        }
        header("Location:?$route&".passgen());
        exit;
    }
    $token=action_token_issue((int)$ku['id'], $cfg['prefix'].'_soil_change');
    bed_soil_list($cfg,$ku,$action,$token,true);
}

/**
 * Список удобрений с сохранением разметки старых страниц.
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 */
function bed_soil_list(array $cfg, array $ku, string $action, string $token, bool $change): void
{
    $pond=$cfg['pond']; $table=$pond?'kolhoz_korm':'kolhoz_soil'.$cfg['suffix'];
    echo $pond ? ($change ? '<h3>Выбери подкормку</h3>' : '<h3>Выбери корм</h3>') : '<h3>Выбери Удобрение</h3>';
    $q=db_querll("SELECT * FROM `$table`");
    echo '<ul>';
    while ($post=db_fetch_array($q)) {
        $image=$pond?'korm':''; $route=$cfg['route'];
        echo "<li style='padding-bottom:8px'>";
        echo "<img width='48' height='48' src='images/soils/$image$post[id].png' alt='o' class='portrait'><div>".($ku['level']>=$post['level']?"<a href='?$route&$action&select=$post[id]".csrf_q()."&once=$token'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)."<span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='minor small'>Ускоряет рост на <span class='title'>".time_left($post['time'])."</span>,опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>$post[rating]</span></div><div style='clear:both'></div></li>";
    }
    echo $pond?'</ul>':'</ul></div>';
    include_once 'inc/foot.php';
}
