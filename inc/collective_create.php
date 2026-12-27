<div class="event"><h1>Создание колхоза</h1></div>
<div class="content">
<div class="content block">
<?php 
if (!isset($ku['id'])) { http_response_code(403); return; }
require_once __DIR__.'/lib/action_token.php';
$need_rubies=1000;
if(isset($_POST['name']))
{
csrf_check();
$name=$_POST['name'];
if($ku['rubies']<$need_rubies)
{
no_rubies($need_rubies-$ku['rubies']);
}
elseif(strlen2($name)<2 || strlen2($name)>24)echo err_game("Длина названия должна быть от 2 до 24 символов.");
elseif(!empty($mc['id']))echo err_game("Сначала покиньте свой колхоз.");
elseif(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective` WHERE `name` = ?", [(string)$_POST['name']]),0)!=0)err_game("Введённое название уже занято.");
elseif($ku['level']<10)err_game("Ваш уровень не позволяет вам создать колхоз, нужен 10-тый уровень!");
else
{
$created=db_tx(static function () use ($ku, $need_rubies, $name, $time): bool {
    $uid = (int)$ku['id'];
    $level = db_val('SELECT level FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]);
    if ($level === null || (int)$level < 10) return false;
    if (!action_token_consume_tx($uid, 'collective_create', $_POST['once'] ?? null)) return false;
    if (!wallet_spend((int)$ku['id'], 'rubies', $need_rubies)) return false;
    if ((int)db_val('SELECT COUNT(*) FROM `kolhoz_collective_user` WHERE `id_user` = ?', [$ku['id']]) !== 0) return false;
    if (db_exec('INSERT INTO `kolhoz_collective` (`name`, `time`) VALUES (?, ?)', [$name, $time]) !== 1) return false;
    $id=db_insert_id();
    if (db_exec("INSERT INTO `kolhoz_collective_user` (`id_user`, `id_collective`, `time`, `status`) VALUES (?, ?, ?, '1')", [$ku['id'], $id, $time]) !== 1) return false;
    return db_exec("INSERT INTO `kolhoz_collective_history` (`id_user`, `id_who`, `id_collective`, `time`, `type`, `dei`) VALUES (?, ?, ?, ?, 'in', 'who')", [$ku['id'], $ku['id'], $id, $time]) === 1;
});
if (http_response_code() === 409) exit;
if ($created) {
header("Location:?mycollective");
exit;
}
wallet_refresh($ku);
if ($ku['rubies'] < $need_rubies) no_rubies($need_rubies-$ku['rubies']);
else err_game("Не удалось создать колхоз.");
}
}
?>
<form action="" method="post"><?php echo csrf_field(); ?>
<input type="hidden" name="once" value="<?php echo action_token_issue((int)$ku['id'], 'collective_create'); ?>">
<label>
Название:<br/>
<input type="text" class="wide" value="" name="name"><br/>
</label>
<input type="submit" value="Создать">
</form>
<div class="small">Цена создания колхоза <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title"><?php  echo $need_rubies; ?></span> рубинов.</div>
</div>
<?php 
include_once 'inc/foot.php';
?>