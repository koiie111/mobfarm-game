<?php 
if(isset($_POST['nick']) && isset($_POST['password']) && isset($_POST['password2']) && isset($_POST['email']))
{
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_user` WHERE `nick` = ? LIMIT 1", [$_POST['nick']]),0)!=0)err_game("Этот ник уже зарегистрирован. Выберите другой!");
elseif( !preg_match("#^([A-Za-zА-Яа-яЁё0-9\-\_\ ])+$#ui", $_POST['nick']))err_game('В нике присутствуют запрещенные символы');
elseif (preg_match("#[a-z]+#ui", $_POST['nick']) && preg_match("#[а-я]+#ui", $_POST['nick']))err_game('Разрешается использовать символы только русского или только английского алфавита');
elseif (preg_match("#(^\ )|(\ $)#ui", $_POST['nick']))err_game('Запрещено использовать пробел в начале и конце ника');
elseif (strlen2($_POST['nick'])<4)err_game('Короткий ник');
elseif (strlen2($_POST['nick'])>16)err_game('Длина ника превышает 16 символов');
elseif (!isset($_POST['email']) || $_POST['email']==NULL)err_game('Необходимо ввести Email');
elseif (strlen2($_POST['email'])>50)err_game('Длина Email превышает 50 символов');
elseif (!preg_match('#^[A-Za-z0-9\-\._]+@[A-Za-z0-9\-]{2,}\.[A-Za-z]{2,4}$#uiD',$_POST['email']))err_game('Неверный формат Email');
elseif(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_user` WHERE `email` = ?", [$_POST['email']]),0)!=0)err_game("Пользователь с этим E-mail уже зарегистрирован");
elseif (password_legacy_length($_POST['password'])<6)err_game('По соображениям безопасности пароль не может быть короче 6 символов');
elseif(password_legacy_length($_POST['password'])>32)err_game('Длина пароля превышает 32 символа');
elseif ($_POST['password']!=$_POST['password2'])err_game('Пароли не совпадают');
else
{
if($_POST['pol']==0)$pol='0';else $pol='1';


if (!db_query("INSERT INTO `kolhoz_user` SET `nick` = ?, `password` = ?, `email` = ?, `pol` = ?, `money` = '500000', `rubies` = '5000', `status` = ?, `id_prig` = ?", [
    $_POST['nick'], auth_hash($_POST['password']), $_POST['email'], $pol,
    db_result(db_query("SELECT COUNT(*) FROM `kolhoz_user`"), 0) == 0 ? 3 : 0,
    ($_POST['id'] ?? '') === '' ? 0 : $_POST['id'],
])) {
    err_game('Не удалось зарегистрироваться. Попробуйте другой ник.');
} else {

session_regenerate_id(true);
$_SESSION['id_user'] = db_insert_id();
if(!empty($_SESSION['ref']))
{
db_query("UPDATE `kolhoz_user` SET `refi` = '".$_SESSION['ref']."' WHERE `id` = '".$_SESSION['id_user']."'");
db_query("UPDATE `kolhoz_user` SET `count_ref` + '1' WHERE `id` = '".$_SESSION['ref']."'");
}

header('Location:/?myfarm');
exit;
}
}
}
?>
<div class="content">
<div class="block">
<ul>
<li class="warn">
Сохрани персонаж и получи <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">5'000</span></span></span> рубинов!
</li><br/>

<li>
<form method="post"><?php echo csrf_field(); ?><ul>
<label>Ник:<br/>
<input type="text" value="" name="nick" maxlength="16"/>
</label>
<div class="small minor">
От 4 до 16 символов. Используйте один алфавит, цифры, дефис, подчёркивание и пробелы внутри ника.
</div>
</li>


<li class="pt">
<label>Пароль:<br/>
<input type="password" value="" name="password"/>
</label>
<div class="small minor">
Пароль от 6 до 32 символов.
</div>
</li>

<li class="pt">
<label>Повтор пароля:<br/>
<input type="password" value="" name="password2"/>
</label>
</li>

<br>
<label>Пол:<br>
<select name='pol'>
<option value='1'>Мужской</option>
<option value='0'>Женский</option>
</select>
</label>
</li>

<li class="pt">
<label>Email:<br/>
<input type="text" value="" name="email" maxlength="50"/>
</label>
<div class="small minor">
Email необходим для восстановления пароля.<br/>
Если Вы его не укажете, или укажете неверно, то восстановление пароля будет невозможно.
</div>
</li>

<li class="pt small minor">
<div class="warn">Внимание!</div>
<div>
После регистрации ник и почту изменить нельзя. На странице «Грядки» купите первую землю бесплатно, вскопайте её и посадите семена. Под растением появится время до сбора урожая.
</div>
</li>
<li class="pt">
<input type="submit" value="Сохранить"/>
</li>
</ul>
</form>
</div>

<div class="block event">
<img width="16" height="16" src="images/icons/back.png" alt="o"/> <a href="./">В начало</a>
</div>
</div>
<?php 
echo "</div>";
exit;
?>