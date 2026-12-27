<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/plant_availability.php';

/** Повышает уровень и возвращает данные прогресса и сообщение.
 * @param array<array-key,mixed> $ku
 * @return array{bigl:int,kr:mixed,level:mixed,message:string}
 */
function tick_level(array &$ku): array
{
$message='';
$before=array_intersect_key($ku,array_flip(['money','rubies','level']));

/*
Переход на следующий уровень.
*/

//Выбираем самый большой уровень из списка уровней

$bigl = 200;
/*Если следующего уровня нет, счётчик показывает весь накопленный опыт.*/
if($ku['level']<$bigl){
if($ku['level']>1){
$rl = 0;
$ql = db_querll("SELECT * FROM `kolhoz_level`");
while($pl=db_fetch_array($ql)){
if($pl['level']<=$ku['level'])$rl=$rl+$pl['rating'];
}
$kr=$ku['rating']-$rl;
}
else $kr=$ku['rating'];
$level=db_fetch_array(db_querll("SELECT * FROM `kolhoz_level` WHERE `level` = '".($ku['level']+1)."' LIMIT 1"));
if($kr>=$level['rating']){
$uid=(int)$ku['id'];
$previousLevel=(int)$ku['level'];
$levelled=db_tx(function () use ($uid, $previousLevel, $ku, $level) {
    $referrals=[];
    if (!empty($ku['refi'])) $referrals[]=[(int)$ku['refi'], 50, 30000, 'Ваш реферал '.$ku['nick'].' достиг '.$level['level'].' уровня! Вам начислено 50 рубинов и 30 000 монет'];
    if ($previousLevel===43) $referrals[]=[(int)$ku['id_prig'], 2000, 5000000, 'Ваш реферал '.$ku['nick'].' достиг 43 уровня! Вам начислено 2 000 рубинов и 5 000 000 монет'];
    $ids=array_values(array_unique(array_filter(array_merge([$uid],array_column($referrals,0)),static fn($id)=>$id>0)));
    sort($ids);
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $locked=db_run("SELECT `id` FROM `kolhoz_user` WHERE `id` IN ($marks) ORDER BY `id` FOR UPDATE",$ids);
    if (!$locked instanceof \mysqli_result) throw new \RuntimeException('Не удалось проверить участников повышения');
    $existing=[];
    while ($row=db_fetch_assoc($locked)) $existing[(int)$row['id']]=true;
    $updated=db_exec('UPDATE `kolhoz_user` SET `level` = ? WHERE `id` = ? AND `level` = ?', [(int)$level['level'], $uid, $previousLevel]);
    if ($updated < 0) throw new \RuntimeException('Не удалось повысить уровень');
    if ($updated !== 1) return false;
    if ((int)$level['rubies'] > 0) wallet_add($uid, 'rubies', (int)$level['rubies']);
    if ((int)$level['level'] > 0) wallet_add($uid, 'money', (int)$level['level']*100);
    foreach ($referrals as [$refId, $rubies, $money, $text]) {
        if (!isset($existing[$refId])) continue;
        wallet_add($refId, 'rubies', $rubies);
        wallet_add($refId, 'money', $money);
        if (db_exec('INSERT INTO `kolhoz_mail` SET `id_user` = ?, `id_kont` = 0, `msg` = ?, `time` = ?, `type` = ?', [$refId, $text, time(), 'to']) !== 1) throw new \RuntimeException('Не удалось записать письмо рефералу');
    }
    return true;
});
if($levelled){
$snapshotBefore = $before;
db_tx_on_rollback(static function () use (&$ku, $uid, $snapshotBefore): void {
    if ((int)($ku['id'] ?? 0) !== $uid) return;
    foreach (['money','rubies','level'] as $field) {
        if (array_key_exists($field,$snapshotBefore)) $ku[$field]=$snapshotBefore[$field]; else unset($ku[$field]);
    }
});
$ku['money']=db_val('SELECT `money` FROM `kolhoz_user` WHERE `id` = ?',[$uid]);
$ku['rubies']=db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = ?',[$uid]);
$message .= "<div class='feedback'>
Поздравляем, Вы получили <span class='title'><span>$level[level]</span> уровень.</span><br>
Вам начислено: <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'>
<span>$level[rubies]</span> и <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".($level['level']*100)."</span>.<br/>";
$semen = db_querll("SELECT `name` FROM `kolhoz_plant` WHERE `level` = ? AND ".farm_available_sql(), [(int)$level['level']]);
if(db_num_rows($semen)>=1){
$message .='Доступны новые семена: ';
While($sem = db_fetch_array($semen)){
$message .= "$sem[name], ";
}
}

$semen = db_querll("SELECT `name` FROM `kolhoz_fish` WHERE `level` = '$level[level]' ");
if(db_num_rows($semen)>=1){
$message .='<br/>Доступны новые рыбы: ';
While($sem = db_fetch_array($semen)){
$message .= "$sem[name], ";
}
}

$semen = db_querll("SELECT `name` FROM `kolhoz_plant2` WHERE `level` = '$level[level]' ");
if(db_num_rows($semen)>=1){
$message .='<br>Доступны новые рецепты: ';
While($sem = db_fetch_array($semen)){
$message .= "$sem[name], ";
}
}

$semen=db_querll("SELECT `name` FROM `kolhoz_tree` WHERE `level` = '$level[level]' ");
if(db_num_rows($semen)>=1){
$message .='<br>Доступны новые деревья: ';
While($sem = db_fetch_array($semen)){
$message .= "$sem[name], ";
}
}

$semen=db_querll("SELECT `name` FROM `kolhoz_pet` WHERE `level` = '$level[level]' ");
if(db_num_rows($semen)>=1){
$message .='<br>Доступны новые животные: ';
While($sem = db_fetch_array($semen)){
$message .= "$sem[name], ";
}
}

$message .="<br/>Хорошего урожая!</div></div></span>";
$ku['level'] = $level['level'];
$rl = 0;
$ql = db_querll("SELECT * FROM `kolhoz_level`");
while($pl = db_fetch_array($ql)){
if($pl['level']<=$ku['level'])$rl=$rl+$pl['rating'];
}
$kr = $ku['rating'] - $rl;
$level = db_fetch_array(db_querll("SELECT * FROM `kolhoz_level` WHERE `level` = '".($ku['level']+1)."' LIMIT 1"));
}
}
}

//Устанавливаем 1 первый уровень, если тот уровень что у пользователя не найден в базе
//Потом уровень будет подбит под сюществующий опыт

return ['bigl'=>$bigl, 'kr'=>$kr ?? null, 'level'=>$level ?? null, 'message'=>$message];
}
