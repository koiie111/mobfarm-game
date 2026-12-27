<?php
if (!isset($time)) { http_response_code(403); return; }

	$set['chat_umnik']='Умник';
	$set['time_chat']=30;

echo "$set[chat_umnik] (".vremja($time).")\n";

$set['umnik_new']=$set['time_chat'];

$set['umnik_help']=60;

$set['umnik_time']=180;

	$chat['id']='621';
db_tx(function () use (&$set, &$chat, &$ank, $time) {
    $room = db_row("SELECT `id` FROM `kolhoz_chat` WHERE `id` = ? AND `type` = 'room' FOR UPDATE", [(int)$chat['id']]);
    if (!$room) return true;
    $insertQuiz = function ($msg, $questionId, $state) use (&$chat, $time) {
        if (db_exec("INSERT INTO `kolhoz_chat` SET `msg` = ?, `id_user` = '2', `type` = 'komm', `mother` = ?, `umnik_st` = ?, `vopros` = ?, `time` = ?", [$msg, (int)$chat['id'], $state, (int)$questionId, $time]) !== 1) {
            throw new \RuntimeException('Не удалось сохранить состояние викторины');
        }
    };
$umnik_last = db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'komm' AND `mother` = '$chat[id]' AND `umnik_st` <> '0' ORDER BY id DESC"));
if ($umnik_last && in_array((int)$umnik_last['umnik_st'], [1, 2, 3], true))
{
$umnik_vopros = db_fetch_assoc(db_query("SELECT * FROM `chat_vopros` WHERE `id` = '$umnik_last[vopros]' LIMIT 1"));
if (!$umnik_vopros) return false;
$umnik_post = db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'komm' AND `mother` = '$chat[id]' AND `msg` like '%$umnik_vopros[otvet]%' AND `umnik_st` = '0' AND `time` >= '".($time-$umnik_last['time'])."' ORDER BY `id` ASC LIMIT 1"));
if($umnik_post!=NULL){

$ank=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$umnik_post[id_user]' LIMIT 1"));


if (!$ank) return false;
$pods = '';
$add_balls=0;
$add_balls_mon=0;

if ($umnik_last['umnik_st']==1){$add_balls=random_int(5 ,15);$add_balls_mon=random_int(10, 50);$pods='не используя подсказок';}
if ($umnik_last['umnik_st']==2){$add_balls=3;$add_balls_mon=5;$pods='используя одну подсказку';}
if ($umnik_last['umnik_st']==3){$add_balls=1;$add_balls_mon=2;$pods='используя обе подсказки';}
$msg="Молодец, $ank[nick].\nТы первым дал верный ответ: $umnik_vopros[otvet] $pods.\n $ank[nick]  получает $add_balls рубинов и $add_balls_mon монет.\nСледующий вопрос через $set[umnik_new] сек.";


$insertQuiz($msg, $umnik_vopros['id'], 4);



wallet_add((int)$ank['id'], 'rubies', $add_balls);
wallet_add((int)$ank['id'], 'money', $add_balls_mon);

}
}
$umnik_last1 = db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `mother` = '$chat[id]' AND `umnik_st` = '1' ORDER BY id DESC"));

if ($umnik_last1!=NULL && $umnik_last['umnik_st']!=4 && $umnik_last1['time']<time()-$set['umnik_time'])
{
$umnik_vopros = db_fetch_assoc(db_query("SELECT * FROM `chat_vopros` WHERE `id` = '$umnik_last1[vopros]' LIMIT 1"));
$msg="На вопрос никто не ответил.\nПравильный ответ: $umnik_vopros[otvet].\nСледующий вопрос через $set[umnik_new] сек.";
$insertQuiz($msg, $umnik_vopros['id'], 4);
}
$umnik_last = db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `mother` = '$chat[id]' AND `umnik_st` <> '0' ORDER BY id DESC"));
if ($umnik_last==NULL || $umnik_last['umnik_st']==4 && $umnik_last['time']<time()-$set['umnik_new'])
{
// задается вопрос
$k_vopr=(int)db_val('SELECT COUNT(*) FROM chat_vopros');
if ($k_vopr === 0) return true;
$umnik_vopros = db_row('SELECT id, vopros, otvet FROM chat_vopros LIMIT ?, 1', [random_int(0, $k_vopr - 1)]);
if ($umnik_vopros === null) return true;
$msg=" Вопрос:  \"$umnik_vopros[vopros]\"\n Ответ:  слово из ".strlen2($umnik_vopros['otvet'])." букв";
$insertQuiz($msg, $umnik_vopros['id'], 1);
}
	if ($umnik_last!=NULL && $umnik_last['umnik_st']==1 && $umnik_last['time']<time()-$set['umnik_help'])
{
$umnik_vopros = db_fetch_assoc(db_query("SELECT * FROM `chat_vopros` WHERE `id` = '$umnik_last[vopros]' LIMIT 1"));
$help=mb_substr($umnik_vopros['otvet'], 0, 1, 'UTF-8');
for ($i=0;$i<strlen2($umnik_vopros['otvet'])-1 ;$i++ ) {
	$help.='*';
}
$msg=" Вопрос:  \"$umnik_vopros[vopros]\"\n Первая подсказка:  $help (".strlen2($umnik_vopros['otvet'])." букв)";
$insertQuiz($msg, $umnik_vopros['id'], 2);
}
if ($umnik_last!=NULL && $umnik_last['umnik_st']==2 && $umnik_last['time']<time()-$set['umnik_help'])
{
$umnik_vopros = db_fetch_assoc(db_query("SELECT * FROM `chat_vopros` WHERE `id` = '$umnik_last[vopros]' LIMIT 1"));
$help=mb_substr($umnik_vopros['otvet'], 0, 2, 'UTF-8');
for ($i=0;$i<strlen2($umnik_vopros['otvet'])-2 ;$i++ ) {
	$help.='*';
}
$msg=" Вопрос:  \"$umnik_vopros[vopros]\"\n Вторая подсказка:  $help (".strlen2($umnik_vopros['otvet'])." букв)";
$insertQuiz($msg, $umnik_vopros['id'], 3);
}
    return true;
});
?>