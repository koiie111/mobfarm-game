<?php 



if (isset($_POST['ank_mails']))
{
$mode = $_POST['ank_mails'];
if (is_string($mode) && in_array($mode, ['1', '2'], true)) {
if (db_exec('UPDATE kolhoz_user SET ank_mails = ? WHERE id = ?', [(int)$mode, (int)$ku['id']]) >= 0) {
$ku['ank_mails'] = $mode;
echo "<div style='background-color:#114411;padding:4px;border:1px solid #CCCC00'>Настройки успешно изменены</div>";
} else {
err_game('Не удалось изменить настройку почты.');
}
} else {
err_game('Неизвестная настройка почты.');
}
}
echo "<div class='event'><h1>Приватность в почте</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
echo "<form method='post' action='index.php?p_mail'>".csrf_field()."\n";
echo' <div class="gend"> - Установите запрет к вашей почте<br/> - Пишут только друзья</div>';

echo "<br />\n<select name=\"ank_mails\">\n";
echo "<option value=\"1\"".(($ku['ank_mails'] ?? '1') == '1' ? " selected" : "").">Все пишут</option>\n";
echo "<option value=\"2\"".(($ku['ank_mails'] ?? '1') == '2' ? " selected" : "").">Только друзья</option>\n";

echo "</select><br />\n";

echo "<input type='submit' name='save' value='Изменить' />\n";
echo "</form></div>\n";
include_once 'inc/foot.php';

?>
