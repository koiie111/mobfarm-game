<?php 
if(isset($_GET['ok']))
{
$login_nick = is_string($_POST['nick'] ?? null) ? $_POST['nick'] : '';
$login_ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if(login_throttle_blocked($login_nick, $login_ip))err_game('Слишком много попыток входа, подождите '.(int)ceil(app_config_get('LOGIN_WINDOW') / 60).' мин.');
elseif (!($_SESSION['id_user'] = auth_login(
    $login_nick,
    is_string($_POST['password'] ?? null) ? $_POST['password'] : ''
))) {login_throttle_fail($login_nick, $login_ip);err_game("Неверный ник или пароль");}
else
{
login_throttle_clear($login_nick, $login_ip);
session_regenerate_id(true);

header("Location:/?myfarm");
exit;
}
}
if(isset($_GET['auth'])){include_once 'inc/auth.php';}
elseif(isset($_GET['reG'])){include_once 'inc/reg.php';}
elseif(isset($_GET['pass'])){include_once 'inc/pass.php';}
elseif(isset($_GET['rules'])){include_once 'inc/rules.php';}



echo '<div class="content">';
echo '<div class="block event">Онлайн-игра Удивительный Колхоз</div>';
echo "<div>";

echo "<div class='content block'><img src='images/logo6.jpg' alt='Удивительный Колхоз'><br>";
echo "<div class='small ptm'>Добро пожаловать в хитовую онлайн-игру!<br>
<img src='images/icons/bullet_green.png' alt='o'/> Грядки, загоны, погреб, пруды.<br/>
<img src='images/icons/bullet_green.png' alt='o'/> Овощная арена, лотерея и садовники.<br/>
<img src='images/icons/bullet_green.png' alt='o'/> Колхозы, вертолёты, селекция, госзаказ.<br/>
<img src='images/icons/bullet_green.png' alt='o'/> Регулярные акции и скидки, активный форум.<br/>
Всё это тебя ждёт в нашей игре.<br/>
Заходи и создавай уютный, цветущий, добрый мир фермы.
</div>
<ul class='pt'>";
echo '<li><img width="16" height="16" src="images/icons/start.png" alt="o"/> <a href="?reG">Начать игру</a></li>';
echo "</ul>";
echo "</div>";
echo "</div></div>";
echo "<div class='block event'>Онлайн <span class='title'>".db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_user` WHERE `date_last` > '".(time()-900)."'"), 0)."</span>, регистраций
<span class='title'>".db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_user`"), 0)."</span></div>";
include_once 'inc/auth.php';
exit;
?>