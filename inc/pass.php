<?php 
// Восстановление пароля (SEC-03): запрос ссылки по нику и Email, затем ?pass&reset=<токен>.
$reset_token = is_string($_GET['reset'] ?? null) ? $_GET['reset'] : (is_string($_POST['reset'] ?? null) ? $_POST['reset'] : '');
$reset_done = false;

if($reset_token!=='')
{
// Шаг 2: форма нового пароля и её обработка. Токен не выводим в страницу без проверки.
if(isset($_POST['password']) && isset($_POST['password2']))
{
$new_pass = is_string($_POST['password']) ? $_POST['password'] : '';
$new_pass2 = is_string($_POST['password2']) ? $_POST['password2'] : '';
if (password_legacy_length($new_pass)<6)err_game('По соображениям безопасности пароль не может быть короче 6 символов');
elseif(password_legacy_length($new_pass)>32)err_game('Длина пароля превышает 32 символа');
elseif ($new_pass!=$new_pass2)err_game('Пароли не совпадают');
elseif (!reset_apply($reset_token, $new_pass))err_game('Ссылка недействительна или устарела. Запросите новую.');
else
{
session_regenerate_id(true);
msg_game('Пароль изменён. Вернитесь в начало и войдите с новым паролем.');
$reset_done = true;
}
}
if(!$reset_done && reset_find($reset_token))
{
// Токен в адресе не должен утекать через Referer на внешние ресурсы
if(!headers_sent())header('Referrer-Policy: no-referrer');
?>
<div class="content">
<div class="block">
<span class="small">Придумайте новый пароль (от 6 до 32 символов).</span>
</div>
<div class="content block">
<form method="post"><?php echo csrf_field(); ?>
<input type="hidden" name="reset" value="<?php echo hsc($reset_token); ?>">
<ul>
<li>
<label>Новый пароль:<br>
<input type="password" value="" name="password">
</label>
</li>
<li class="pt">
<label>Повторите пароль:<br>
<input type="password" value="" name="password2">
</label>
</li>
<li class="pt">
<input type="submit" value="Сменить пароль">
</li>
</ul>
</form>
</div>
</div>
<?php 
exit;
}
if(!$reset_done)err_game('Ссылка недействительна или устарела. Запросите новую.');
}
elseif(isset($_POST['nick']) && isset($_POST['email']))
{
// Шаг 1: ответ одинаков для существующего и несуществующего аккаунта.
reset_request(
    is_string($_POST['nick']) ? $_POST['nick'] : '',
    is_string($_POST['email']) ? $_POST['email'] : '',
    (string)($_SERVER['REMOTE_ADDR'] ?? '')
);
msg_game('Если ник и Email совпадают с данными профиля, на этот адрес отправлено письмо со ссылкой для смены пароля. Ссылка действует 1 час.');
}
?>
<div class="content">

<div class="block">
<span class="small">Укажите свои логин и Email (Email должен совпадать с тем, который Вы указали в своём профиле).
        На указанный адрес будет отправлена ссылка для смены пароля.</span>
</div>
<div class="content block">
<form method="post"><?php echo csrf_field(); ?>
<ul>
<li>
<label>Ник:<br>
<input type="text" value="" name="nick">
</label>
</li>
<li class="pt">
<label>Email:<br>
<input type="text" value="" name="email">
</label>
</li>
<li class="pt">
<input type="submit" value="Отправить">
</li>
</ul>
</form>
</div>

<div class="block event">
<img width="16" height="16" src="images/icons/back.png" alt="o"/> <a href="../">В начало</a>
</div>
</div>
<?php 
exit;
?>
