<?php
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) return;
require_once 'inc/lib/action_token.php';
$cena=100;
if(isset($_POST['nick'], $_POST['mdp']) && is_string($_POST['nick']) && $_POST['mdp']==$ku['mdp'])
{
if( !preg_match("#^([A-Za-zА-Яа-яЁё0-9\-\_\ ])+$#ui", $_POST['nick']))err_game('В нике присутствуют запрещенные символы');
elseif (preg_match("#[a-z]+#ui", $_POST['nick']) && preg_match("#[а-я]+#ui", $_POST['nick']))err_game('Разрешается использовать символы только русского или только английского алфавита');
elseif (preg_match("#(^\ )|(\ $)#ui", $_POST['nick']))err_game('Запрещено использовать пробел в начале и конце ника');
elseif (strlen2($_POST['nick'])<4)err_game('Короткий ник');
elseif (strlen2($_POST['nick'])>32)err_game('Длина ника превышает 32 символа');
else
{
$uid=(int)$ku['id'];
$nick=(string)$_POST['nick'];
$taken = false;
$changed=db_tx(function () use ($uid, $nick, $cena, &$taken) {
if (db_val('SELECT id FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]) === null) return false;
if (!action_token_consume_tx($uid, 'change_nickname', $_POST['once'] ?? null)) return false;
if ((int)db_result(db_querll('SELECT COUNT(*) FROM `kolhoz_user` WHERE `nick` = ?', [$nick]), 0) !== 0) {
    $taken = true;
    return false;
}
if (!wallet_spend($uid, 'rubies', $cena)) return false;
if (db_exec('UPDATE `kolhoz_user` SET `nick` = ? WHERE `id` = ?', [$nick, $uid]) !== 1) throw new \RuntimeException('Не удалось изменить ник');
return true;
});
if (http_response_code() === 409) exit;
if ($changed) {
$_SESSION['msg']="Ник успешно изменён!";
header("Location:?user=$ku[id]");
exit;
}
if ($taken) err_game("Этот ник уже зарегистрирован. Выберите другой!");
else {
    wallet_refresh($ku);
    no_rubies(max(0, $cena-$ku['rubies']));
}
}
}
?>
<div class="event">
<h1>Смена ника</h1>
</div>
<div class="content">
<div class="content block">
<div>
Услуга является платной и стоит <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span>100</span> рубинов.</div>
<form class="pt" method="post"><?php echo csrf_field(); ?>
<input type="hidden" name="once" value="<?php echo action_token_issue((int)$ku['id'], 'change_nickname'); ?>"><div
style="width:0px;height:0px;position:absolute;left:-100px;top:-100px;overflow:hidden"><input type="hidden" name="mdp" value="<?php  echo hsc($ku['mdp']);?>"></div>
<label>
<div>Новый ник:</div>
<div><input type="text" class="wide" value=""
name="nick"></div>
</label>
<div>
<input type="submit" value="Сменить">
</div>
</form>
</div>
<?php  include_once 'inc/foot.php'; ?>