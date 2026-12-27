<?php
require_once __DIR__ . '/lib/view.php';
require_once __DIR__ . '/lib/bbcode.php';
require_once __DIR__ . '/lib/catalog_image.php';
require_once __DIR__ . '/lib/wallet.php';
require_once __DIR__ . '/lib/collective_rating.php';
require_once __DIR__ . '/lib/pending_income.php';
require_once __DIR__ . '/lib/compact_number.php';
function br($msg,$br='<br/>'){
return preg_replace("#((<br( ?/?)>)|\n|\r)+#i",$br, $msg);
}
function clean_q($msg){
$msg=str_replace(array('[q]','[/q]'),'',$msg);
return $msg;
}


function admin_mod($id){
$user = db_row('SELECT `status`, `dostup` FROM `kolhoz_user` WHERE `id` = ?', [(int)$id]);
return $user !== null && is_admin($user);
}

function razdelen($num){
if (is_float($num)) return number_format($num,0,'',"'");
$value=wallet_decimal_string((string)$num);
[$integer,$fraction]=array_pad(explode('.', $value, 2), 2, null);
$integer=preg_replace('/(?<=\d)(?=(?:\d{3})+$)/', "'", $integer);
return $integer.($fraction === null ? '' : '.'.$fraction);
}

function normal_number($num){
if (is_int($num) || is_string($num)) return wallet_decimal_string((string)$num);
return number_format($num,0,'','');
}

// Данные оформления игрока загружаются один раз за запрос.
function player_display_row($id){
static $rows=[];
$id=(int)$id;
if (!array_key_exists($id, $rows)) {
$rows[$id]=db_row('SELECT id, date_last, nick, color_nick, plat_rol_time, plat_rol, status, pol, level, iconka FROM kolhoz_user WHERE id = ?', [$id]);
}
return $rows[$id];
}

function plat_rol($id, $znash){
global $ku;
if($ku['id']!=$id){$inf_rol = player_display_row($id);
} else {$inf_rol = $ku;}
if(($inf_rol['plat_rol_time'] ?? 0)>time()){
if($inf_rol['plat_rol']=='blatnoy'){$dost = array('vhod_v_kh');}
if(in_array($znash,$dost ?? [])){return true;} else {return false;}
} else {return false;}
}

function plat_rol_name($id){
global $ku;
if($ku['id']!=$id){$inf_rol = player_display_row($id);
} else {$inf_rol = $ku;}
if(($inf_rol['plat_rol_time'] ?? 0)>time()){
if($inf_rol['plat_rol']=='blatnoy'){return 'Блатной';}
else {return '';}
} else {return '';}
}

function nc($id, $author=null){
$ank = $author===null ? player_display_row($id) : $author;
if (!$ank) return "<span class='nick'>Удалённый игрок</span>";
$t = time()-30;
$tt = time()-300;
$ttt = time()-600;

if ($ank['date_last']>=$tt  &&  $ank['date_last']<=$t){
$off="";
}
elseif ($ank['date_last']>=$ttt  &&  $ank['date_last']<=$tt){
$off="";
}
else $off="";

if($ank['color_nick']){
return "<span class='nick".hsc($ank['color_nick'])."'>".hsc($ank['nick']).$off."</span>";
}

if($ank['plat_rol_time']>time()){
return "<span class='nick".($ank['plat_rol']=='blatnoy'?'Plat_rol_1':null)."'>".hsc($ank['nick'])."$off</span>";
}

return "<span class='nick".($ank['status']==1?"Supporter":null)."".($ank['status']==2?"Moderator":null)."".($ank['status']==3?"Admin":null)."".($ank['status']==10?"Charli":null)."'>".hsc($ank['nick'])."$off</span>";
}

function output_text($str,$user=0,$author=null,?array $smiles=null){
$uk=$author===null ? db_row('SELECT status, plat_rol_time, plat_rol FROM kolhoz_user WHERE id = ?', [(int)$user]) : $author;
if ($str === null || (!is_scalar($str) && !$str instanceof Stringable)) $str = '';
$str=htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // экранируем HTML, сохраняя обычный текст
// Сохраняем картинки отдельно: links() и смайлы не должны менять URL.
$imageHtml=[];
$imagePrefix=bin2hex(random_bytes(16));
$ownHosts=site_own_hosts(site_base_url(), (string)($_SERVER['HTTP_HOST'] ?? ''), (string)($_SERVER['SERVER_NAME'] ?? ''));
$str=preg_replace_callback('/\[img](.*?)\[\/img\]/is', function ($match) use (&$imageHtml, $imagePrefix, $ownHosts) {
    $image=bbcode_image($match[1], $ownHosts);
    if ($image === null) return $match[0];
    $key=$imagePrefix.count($imageHtml).'X';
    $imageHtml[$key]=$image;
    return $key;
}, $str);
require_once __DIR__ . '/lib/catalog.php';
// Ключи BBCode-картинок должны сохраниться до восстановления разметки.
$imageKeys = array_keys($imageHtml);
$str = strtr($str, array_combine($imageKeys, $imageKeys) + ($smiles ?? catalog_smile_replacements()));
{
$str=links($str); // обработка ссылок
if(($uk['plat_rol_time'] ?? 0)>time()){
$str="<span class='nick".($uk['plat_rol']=='blatnoy'?'Plat_rol_1':null)."'>$str</span>";
} else {
$str="<span class='nick".(($uk['status'] ?? 0)==1?"Supporter":null)."".(($uk['status'] ?? 0)==2?"Moderator":null)."".(($uk['status'] ?? 0)==3?"Admin":null)."".(($uk['status'] ?? 0)==10?"Charli":null)."'>$str</span>";
}
$bbcode=array();
$str=preg_replace_callback('/\[color=([^\]\r\n]+)\](.*?)\[\/color\]/is', static function ($match) {
    $color=strtolower($match[1]);
    $names=['black', 'white', 'red', 'green', 'blue', 'yellow', 'orange', 'purple', 'gray', 'grey'];
    if (!preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/D', $color) && !in_array($color, $names, true)) return $match[0];
    return '<span style="color:'.$color.'">'.$match[2].'</span>';
}, $str);
$bbcode['/\[i\](.+)\[\/i\]/isU']='<i>$1</i>';
$bbcode['/\[s\](.+)\[\/s\]/isU']='<s>$1</s>';
$bbcode['/\[b\](.+)\[\/b\]/isU']='<b>$1</b>';
$bbcode['/\[u\](.+)\[\/u\]/isU']='<u>$1</u>';
$str=preg_replace_callback('/\[size=([0-9]+)\](.*?)\[\/size\]/is', static function ($match) {
    $size=(int)$match[1];
    if ($size<8 || $size>32) return $match[0];
    return '<span style="font-size:'.$size.'px;">'.$match[2].'</span>';
}, $str);
if (count($bbcode)){$str= preg_replace(array_keys($bbcode), array_values($bbcode), $str);}
}
$str=br($str);
return strtr($str, $imageHtml);
}



function cpgs($count){
$count=(int)$count+1;
if($count>=0 && $count<=9)$cena=1;
elseif($count>=10 && $count<=19)$cena=2;
elseif($count>=20 && $count<=29)$cena=5;
elseif($count>=30 && $count<=39)$cena=10;
elseif($count>=40 && $count<=49)$cena=15;
elseif($count>=50 && $count<=59)$cena=20;
elseif($count>=60 && $count<=69)$cena=25;
elseif($count>=70 && $count<=79)$cena=50;
elseif($count>=80 && $count<=89)$cena=100;
elseif($count>=90 && $count<=99)$cena=250;
elseif($count>=100 && $count<=150)$cena=500;
elseif($count>=160 && $count<=200)$cena=1000;
else $cena=2000;
return $cena;
}

function on_k($id, $author=null)
{
$usk=$author===null ? player_display_row($id) : $author;
if (!$usk || !isset($usk['date_last'], $usk['pol'], $usk['level'])) return;
if (!empty($usk['iconka']) && !in_array((string)$usk['pol'], ['0', '1'], true)) return;
$us=$usk;
$t=time()-600;
if($usk['date_last']<=$t)
{
if($us['pol']==0)
{
if($usk['level']>=0 && $usk['level']<30)$img="user_female_offline.png";
elseif($usk['level']>=30 && $usk['level']<35)$img="user_female_gold_offline.png";
elseif($usk['level']>=35 && $usk['level']<40)$img="user_female_platin_offline.png";
elseif($usk['level']>=40 && $usk['level']<45)$img="user_female_green_offline.png";
else $img="user_female_45_offline.png";
}
else
{
if($usk['level']>=0 && $usk['level']<30)$img="user_male_offline.png";
elseif($usk['level']>=30 && $usk['level']<35)$img="user_male_gold_offline.png";
elseif($usk['level']>=35 && $usk['level']<40)$img="user_male_platin_offline.png";
elseif($usk['level']>=40 && $usk['level']<45)$img="user_male_green_offline.png";
else $img="user_male_45_offline.png";
}

}
else
{
if($us['pol']==0)
{
if($usk['level']>=0 && $usk['level']<30)$img="user_female.png";
elseif($usk['level']>=30 && $usk['level']<35)$img="user_female_gold.png";
elseif($usk['level']>=35 && $usk['level']<40)$img="user_female_platin.png";
elseif($usk['level']>=40 && $usk['level']<45)$img="user_female_green.png";
else $img="user_female_45.png";
}
else
{
if($usk['level']>=0 && $usk['level']<30)$img="user_male.png";
elseif($usk['level']>=30 && $usk['level']<35)$img="user_male_gold.png";
elseif($usk['level']>=35 && $usk['level']<40)$img="user_male_platin.png";
elseif($usk['level']>=40 && $usk['level']<45)$img="user_male_green.png";
else $img="user_male_45.png";
}
}
if(!empty($usk['iconka'])){
if($usk['pol']==1){$pref='male';}elseif($usk['pol']==0){$pref='female';}
if($usk['date_last']<=$t){$prefix='_off';}else{$prefix='';}
$img=''.$usk['iconka'].'_'.$pref.''.$prefix.'.png';
$papka='iconka';
}else{$papka='icons';}
echo "<img width='16' height='16' src='images/".$papka."/".$img."'/>";
}
function antimat($text)
{
$mat=array('Сука','сука','Хуй','хуй','Пидр','пидр','Гандон','гандон','Пизда','пизда','Хуйня','хуйня','Еблан','еблан','Уебан','уебан','Мудак','мудак','Уёбок','уёбок','Уебок','уебок','Клитор','клитор','Блять','блять','Блядь','блядь','Пиздеть','пиздеть','Ебать','ебать');
foreach (array_unique($mat) as $word) {
    $replaced = preg_replace('/'.preg_quote($word, '/').'/iu', 'Мат', $text);
    if ($replaced !== null) $text = $replaced;
}
return $text;
}
function antispam($ants)
{
return preg_replace("#(https?|ftp)://\S+[^\s.,>)\];'\"!?]#", '', $ants);
}
function time_left($tl){
$d=3600*24;
$day=floor($tl/$d);
$tl=$tl-($d*$day);
$hour=floor($tl/3600);
$tl=$tl-(3600*$hour);
$minute=floor($tl/60);
$tl=$tl-(60*$minute);
$second=floor($tl);
$dayt="".($day>0?"$day д. ":null)."";
$hourt="".($hour>0?"$hour ч. ":null)."";
$minutet="".($minute>0?"$minute м. ":null)."";
$secondt="".($second>0?"$second с. ":null)."";
if($day>0){
$minutet=NULL;
$secondt=NULL;
}
if($hour>0 && $day==0){
$secondt=NULL;
$dayt=NULL;
}
return "$dayt$hourt$minutet$secondt";
}

function rating($rating_qq){
return compact_decimal(normal_number($rating_qq));
}

function rl2($lr){
$llr=$lr+1;
if($llr==2)$lr=25;
elseif($llr==3)$lr=75;
elseif($llr==4)$lr=150;
elseif($llr==5)$lr=300;
elseif($llr==6)$lr=500;
elseif($llr==7)$lr=1000;
elseif($llr==8)$lr=1500;
elseif($llr==9)$lr=3000;
elseif($llr==10)$lr=5000;
elseif($llr==11)$lr=7500;
elseif($llr==12)$lr=10000;
else $lr=0;
return $lr;
}

function minus_money($money){
global $ku;
return wallet_adjust((int)$ku['id'], 'money', $money, -1);
}

function minus_rubies($rubies){
global $ku;
return wallet_adjust((int)$ku['id'], 'rubies', $rubies, -1);
}

function minus_zkl($zkl){
global $ku;
return wallet_adjust((int)$ku['id'], 'zkl', $zkl, -1);
}

function minus_euro($euro){
global $ku;
return wallet_adjust((int)$ku['id'], 'euro', $euro, -1);
}

function plus_money($money){
global $ku;
return wallet_adjust((int)$ku['id'], 'money', $money);
}

function plus_almaz($almaz){
global $ku;
return wallet_adjust((int)$ku['id'], 'almaz', $almaz);
}

function plus_rating($rating){
global $ku;
return wallet_adjust((int)$ku['id'], 'rating', $rating);
}

function plus_zont($zont){
global $ku;
return wallet_adjust((int)$ku['id'], 'zont', $zont);
}

function plusa_money($money){
global $ank;
return wallet_adjust((int)$ank['id'], 'money', $money);
}

function plus_rubies($rubies){
global $ku;
return wallet_adjust((int)$ku['id'], 'rubies', $rubies);
}

function plusa_rubies($rubies){
global $ank;
return wallet_adjust((int)$ank['id'], 'rubies', $rubies);
}

function cpw($count){
$count=(int)$count+1;
if($count==1)$cena=25;
elseif($count==2)$cena=50;
elseif($count==3)$cena=100;
elseif($count==4)$cena=500;
elseif($count==5)$cena=1500;
elseif($count==6)$cena=3000;
else $cena=0;
return $cena;
}

function rl($lr){
$llr=$lr+1;
if($llr==2)$lr=1;
elseif($llr==3)$lr=3;
elseif($llr==4)$lr=5;
elseif($llr==5)$lr=10;
elseif($llr==6)$lr=25;
elseif($llr==7)$lr=50;
elseif($llr==8)$lr=100;
elseif($llr==9)$lr=250;
elseif($llr==10)$lr=500;
elseif($llr==11)$lr=1000;
elseif($llr==12)$lr=2000;
else $lr=0;
return $lr;
}

function cpg($count){
$count=(int)$count+1;
if($count==5)$cena=10;
elseif($count==6)$cena=25;
elseif($count==7)$cena=50;
elseif($count==8)$cena=100;
elseif($count==9)$cena=250;
elseif($count>=10 && $count<=12)$cena=500;
elseif($count>=13 && $count<=40)$cena=1000;
else $cena=0;
return $cena;
}

//цены на шахты
function cpsh($count, $alm){
$count++;
if($alm == true){$cena = ($count*100000000)*7;}
elseif($count<4){$cena = $count*100;} else {$cena = $count*100000000;}
return $cena;
}

//цены на белты в алмазной
function cp_belts($count){
$result = $count+=1;
return $result;
}

function cpf($count){
$count=(int)$count+1;
if($count==5)$cena=10;
elseif($count==6)$cena=25;
elseif($count==7)$cena=50;
elseif($count==8)$cena=100;
elseif($count==9)$cena=250;
elseif($count>=10 && $count<=12)$cena=500;
elseif($count>=13 && $count<=40)$cena=1000;
else $cena=0;
return $cena;
}



function no_rubies($rubies){
echo "<div class='feedback'><ul><li class='title'>У Вас не хватает <span>рубинов</span>:<img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".pending_income_floor($rubies)."</span></li><li><img width='16' height='16' src='images/icons/converter.png' alt='o'> <a href='?converter'>Обменять</a></li></ul></div>";
}

function no_zkl($zkl){
echo "<div class='feedback'><ul><li class='title'>У Вас не хватает <span>Золотых ключей</span>:<img width='16' height='16' src='images/icons/zkl.png' alt='o'> <span>".pending_income_floor($zkl)."</span></li></ul></div>";
}

function no_euro($euro){
echo "<div class='feedback'><ul><li class='title'>У Вас не хватает <span>Евро</span>:<img width='16' height='16' src='images/euro.png' alt='o'> <span>".pending_income_floor($euro)."</span></li></ul></div>";
}




function update_mc($rating){
global $mc,$mcu,$ku,$time;
if($mcu && $mc){
$collectiveId=(int)$mc['id'];
$memberId=(int)$mcu['id'];
$userId=(int)$ku['id'];
$updated=collective_rating_credit($rating, $userId, $collectiveId, $memberId, (int)$time);
if($updated){
wallet_snapshot_on_rollback('mc', $collectiveId, 'rating');
wallet_snapshot_on_rollback('mcu', $memberId, 'rating');
$mc['rating']=db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = ?', [$collectiveId]);
$mcu['rating']=db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = ?', [$memberId]);
}
}
}


function no_money_ct($money){
global $mc;
echo "<div class='feedback'>\n
<ul>\n
<li class='title'>В колхозной кассе не хватает <span>монет</span>: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".pending_income_floor($money)."</span></li>\n
<li>В кассу может внести средства любой житель колхоза добровольно или через налоги.</li>\n
<li><a href='?collective=$mc[id]&cash'>Пополнить кассу</a></li>\n
<li><a href='?collective=$mc[id]&taxes'>В налоговую</a></li>\n
</ul>\n
</div>\n";
}

function no_rubies_ct($rubies){
global $mc;
echo "<div class='feedback'>\n
<ul>\n
<li class='title'>В колхозной кассе не хватает <span>рубинов</span>: <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".pending_income_floor($rubies)."</span></li>\n
<li>В кассу может внести средства любой житель колхоза.</li>\n
<li><a href='?collective=$mc[id]&cash'>Пополнить кассу</a></li>\n
<li><a href='?collective=$mc[id]&flowerbed'>На клумбу</a></li>\n
</ul>\n
</div>\n";
}

function harvest($harvest){
echo "<div class='feedback'><img width='16' height='16' src='images/icons/seat.png' alt='o'>Собрано: <span>".floor($harvest)." шт.</span>";
echo "</div>";
}

function first_function(){
echo "<div class='feedback'>Вы нашли <img width='16' height='16' src='images/icons/colors.png' alt='o'>  <span>зонтик</span></div>";
}

function harvest2($harvest2){
echo "<div class='feedback'><img width='16' height='16' src='images/icons/recipes.png' alt='o'>Готово: <span>".floor($harvest2)." банок</span></div>";
}

function harvest3($harvest3){
echo "<div class='feedback'>Вы нашли<img width='16' height='16' src='images/icons/colors.png' alt='o'> <span>зонтик</span>";
echo "</div>";
}

function ratingg($rating){
echo "<div class='feedback'><img width='16' height='16' src='images/icons/experience.png' alt='o'>Опыт +<span>".pending_income_floor($rating)."</span></div>";
}


function money($money){
global $mc;
echo "<div class='feedback'><img width='16' height='16' src='images/icons/money.png' alt='o'>Доход: <span>".pending_income_floor($money)." мон.</span>";
if (($mc['nalog'] ?? 0)>0){
$nmoney=pending_income_tax($money,$mc['nalog']);
echo " <span class='minor'>(колхозный налог <span><img
width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$nmoney</span></span>)</span>";
}
echo "</div>";
}


function my_esc($str){
return db_escape($str);
}

function links_preg1($arr){
$url=html_entity_decode($arr[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
if (preg_match('/[\x00-\x20\x7f\\\\<>"\'\[\]]/', $url)) return $arr[2];
if (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false) {
return '<a href="'.hsc($url).'" rel="nofollow noopener ugc">'.$arr[2].'</a>';
}
// Относительный адрес допустим только без схемы и без сетевого префикса.
if (!preg_match('#^(?:[a-z][a-z0-9+.\-]*:|//)#i', $url) && !str_contains($url, ':')) {
return '<a href="'.hsc($url).'">'.$arr[2].'</a>';
}
return $arr[2];
}

function clear_arena(){
$time=time();
///////
$req = db_query("SELECT * FROM `arena` WHERE `timer`<'$time'");
While($inv = db_fetch_assoc($req))
{
db_query("DELETE FROM `arena` WHERE id='$inv[id]'");//чистим заявки
}
}

function links_preg2($arr){
$url=html_entity_decode($arr[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
if (preg_match('/[\x00-\x20\x7f\\\\<>"\'\[\]]/', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) return $arr[0];
return $arr[1].'<a href="'.hsc($url).'" rel="nofollow noopener ugc">'.$arr[2].'</a>'.$arr[4];
}

function links($msg){
$msg=preg_replace_callback('/\[url=(.+)\](.+)\[\/url\]/isU', 'links_preg1', $msg);
$msg=preg_replace_callback('~(^|\s)(https?://([^ \r\n\t`\'"]+))(\s|$)~iu', 'links_preg2', $msg);
return $msg;
}

function strlen2($str){
return mb_strlen((string)$str, 'UTF-8');
}

// Исторический лимит пароля: кириллица из прежнего списка считается за символ, остальные байты без изменений.
function password_legacy_length($str){
$rus=array('й','ц','у','к','е','н','г','ш','щ','з','х','ъ','ф','ы','в','а','п','р','о','л','д','ж','э','я','ч','с','м','и','т','ь','б','ю','Й','Ц','У','К','Е','Н','Г','Ш','Щ','З','Х','Ъ','Ф','Ы','В','А','П','Р','О','Л','Д','Ж','Э','Я','Ч','С','М','И','Т','Ь','Б','Ю');
return strlen(str_replace($rus, '0', $str));
}

function page($k_page=1){ // Выдает текущую страницу
$page=1;
if (isset($_GET['page'])){
if ($_GET['page']=='end')$page=intval($k_page);elseif(is_numeric($_GET['page'])) $page=intval($_GET['page']);}
if ($page<1)$page=1;
if ($page>$k_page)$page=$k_page; return $page;
}

function k_page($k_post=0,$k_p_str=10){ // Высчитывает количество стран
if ($k_post!=0){$v_pages=ceil($k_post/$k_p_str);return $v_pages;}
else return 1;}

function vremja($num){
if((date("Y",$num)==date("Y"))&&(date("z",$num)==(date("z")-1))){$result = 'Вчера в '.date("H:i",$num);}
elseif((date("Y",$num)==date("Y"))&&(date("z",$num)==date("z"))){$result = 'Сегодня в '.date("H:i",$num);} else {
if(date("Y",$num)==date("Y")){$result_init = date("d M H:i",$num);} else {$result_init = date("d M Y в H:i",$num);}
$str_is = array('Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec');
$str_res = array('Янв','Фев','Мар','Апр','Май','Июн','Июл','Авг','Сен','Окт','Ноя','Дек');
$result = str_replace($str_is, $str_res, $result_init);}
return $result;
}

function rubies($rubies){
global $mc,$ku,$mcu;
echo "<div class='feedback'><img width='16' height='16' src='images/icons/ruby.png' alt='o'>Вы заработали: <span>".pending_income_floor($rubies)." рубинов</span>";
if($mc['nalog']>0){
$nrubies=pending_income_tax($rubies,$mc['nalog']);
db_querll("UPDATE `kolhoz_user` SET `urubies` = '0' WHERE `id` = '$ku[id]'");
echo " <span class='minor'>(колхозный налог <span><img
width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$nrubies</span></span>)</span>";
}
echo "</div>";
db_querll("UPDATE `kolhoz_user` SET `urubies` = '0' WHERE `id` = '$ku[id]'");
}

function passgen($k_simb=8, $types=3){
$password="";
$small="abcdefghijklmnopqrstuvwxyz";
$large="ABCDEFGHIJKLMNOPQRSTUVWXYZ";
$numbers="1234567890";
for ($i=0; $i<$k_simb; $i++) {
$type=random_int(1,min($types,3));
switch ($type) {
case 3:
$password.=$large[random_int(0,25)];
break;
case 2:
$password.=$small[random_int(0,25)];
break;
case 1:
$password.=$numbers[random_int(0,9)];
break;
}
}
return $password;
}
$passgen=passgen();

function update_ku($field,$value){
global $ku;
db_querll("UPDATE `kolhoz_user` SET `".$field."` = '".$value."' WHERE `id` = '$ku[id]'");
return $value;
}

function get_user($ku_id=0){
if ($ku_id==0){
$ank2['id']=0;
$ank2['nick']='Почтовый сервис';
$ank2['level']=10;
$ank2['dostup']=1;
$ank2['pol']=0;
return $ank2;
}
}

// Защита от CSRF для действий администратора: запрос должен идти с этого же сайта
function check_same_origin(){
$ref=isset($_SERVER['HTTP_REFERER'])?parse_url($_SERVER['HTTP_REFERER'],PHP_URL_HOST):'';
$host=preg_replace('#:\d+$#','',$_SERVER['HTTP_HOST']);
if($ref=='' || strcasecmp($ref,$host)!=0){header('HTTP/1.0 403 Forbidden');exit('Запрос отклонён');}
}

// Безопасное сохранение загруженной картинки: формат проверяется по содержимому,
// PNG/JPEG перекодируются через GD; GIF сохраняет анимацию, если не содержит PHP-тегов.
function safe_move_uploaded_file($tmp,$dest){
if(!is_uploaded_file($tmp) || filesize($tmp)>3145728 || !function_exists('imagecreatefromstring'))return false;
$info=@getimagesize($tmp);
if(!$info || !in_array($info[2],array(IMAGETYPE_GIF,IMAGETYPE_JPEG,IMAGETYPE_PNG)))return false;
if($info[0]>5000 || $info[1]>5000)return false;
$ext=strtolower(pathinfo($dest,PATHINFO_EXTENSION));
if(!in_array($ext,array('png','jpg','jpeg','gif')))return false;
if($ext=='gif'){
$bytes=file_get_contents($tmp);
if($bytes===false || str_contains($bytes,'<?'))return false;
$ok=move_uploaded_file($tmp,$dest);
if($ok)@chmod($dest,0644);
return $ok;
}
$img=@imagecreatefromstring(file_get_contents($tmp));
if(!$img)return false;
if($ext=='png'){
imagealphablending($img,false);
imagesavealpha($img,true);
$ok=imagepng($img,$dest);
}else $ok=imagejpeg($img,$dest,90);
if($ok)@chmod($dest,0644);
return $ok;
}
?>
