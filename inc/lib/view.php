<?php

declare(strict_types=1);

function hsc(mixed $text): string
{
    if ($text === null || (!is_scalar($text) && !$text instanceof Stringable)) return '';
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/** Результат исторически равен null, некоторые страницы передают его в echo. */
function err_game(mixed $msg): null
{
    echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelERROR'><span class='feedbackPanelERROR'>".hsc($msg)."</span></li></ul></div>";
    return null;
}

function msg_game(mixed $msg): void
{
    echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>".hsc($msg)."</span></li></ul></div>";
}

function no_money(int|float|string $money): void
{
    no_money_exact(floor((float)$money));
}

function no_money_exact(mixed $money): void
{
    echo "<div class='feedback'><ul><li class='title'>У Вас не хватает <span>монет</span>:<img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".hsc($money)."</span></li><li></li><li><img width='16' height='16' src='images/icons/warehouse.png' alt='o'>
<a href='?warehouse'>Продать товар из амбара</a></li><li><img width='16' height='16' src='images/icons/converter.png' alt='o'> <a href='?converter'>Обменять</a></li></ul></div>";
}

function podtv(mixed $yes_link, mixed $no_link): null
{
    if (is_string($yes_link) && str_starts_with($yes_link, '?')) {
        [$query, $fragment] = array_pad(explode('#', $yes_link, 2), 2, null);
        parse_str(substr($query, 1), $parameters);
        $hasToken = array_key_exists(CSRF_PARAM, $parameters);
        if (!$hasToken) $query .= csrf_q();
        $yes_link = $query . ($fragment === null ? '' : '#' . $fragment);
    }
    $yes_href = hsc($yes_link);
    $no_href = hsc($no_link);
    echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="'.$yes_href.'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="'.$no_href.'"><span>
Нет, отказываюсь</span></a></li></ul>';
    return null;
}

function str(string $link='?', int $k_page=1, int $page=1): void{ // Вывод номеров страниц (только на первый взгляд кажется сложно ;))
$link=hsc($link);
if ($page<1)$page=1;
echo "<div class=\"minor\">\n";
echo " ";
echo "<br />\n";
if ($page!=1)echo "<a href=\"".$link."page=1\" title='Первая страница'>[&lt;&lt;]</a>";
if ($page!=1)echo "<a href=\"".$link."page=1\" title='Страница №1'>[1]</a>";else echo "[1]";
for ($ot=-3; $ot<=3; $ot++){
if ($page+$ot>1 && $page+$ot<$k_page){
if ($ot==-3 && $page+$ot>2)echo " ...";
if ($ot!=0)echo " <a href=\"".$link."page=".($page+$ot)."\" title='Страница №".($page+$ot)."'>[".($page+$ot)."]</a>";else echo "[".($page+$ot)."]";
if ($ot==3 && $page+$ot<$k_page-1)echo " ...";}}
if ($page!=$k_page)echo " <a href=\"".$link."page=end\" title='Страница №$k_page'>[$k_page]</a> ";elseif ($k_page>1)echo " [$k_page]";
if ($page!=$k_page)echo "<a href=\"".$link."page=end\" title='Последняя страница'>[&gt;&gt;]</a>";
echo "</div>\n";
}
