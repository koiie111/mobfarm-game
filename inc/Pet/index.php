<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
if (!isset($time)) return;
require_once 'inc/lib/pet_economy.php';
require_once 'inc/lib/action_token.php';

if($ku['id']==175){echo'У вас заблокирована возможность использования питомца'; ///пишем что нет питомца
                   
include_once 'inc/foot.php';
                   exit;}
$petActionKeys=['name','corm','water','NoZags','YesZags','Razvod'];
if (count(array_intersect($petActionKeys,array_keys($_GET)))>1) {
    csrf_check();
    http_response_code(400);
    exit;
}
unset($petActionKeys);
if (isset($_GET['name'], $_POST['name'])) {
    csrf_check();

    $uid=(int)$ku['id'];
    $petNameOnce=$_POST['once'] ?? null;
    $petNameRenamed=pet_economy_action($uid, 'name', $time, (string)$_POST['name'],
        static fn(): bool => action_token_consume_tx($uid, 'pet_name', $petNameOnce));
    if (http_response_code() === 409) exit;
    if ($petNameRenamed) { header('Location:?Pet'); exit; }
}
if (isset($_GET['corm']) || isset($_GET['water'])) {
    csrf_check();
    $uid=(int)$ku['id'];
    $petCareCareAction=isset($_GET['corm']) ? 'corm' : 'water';
    $petCareOnce=$_GET['once'] ?? null;
    $petCareCared=pet_economy_action($uid, $petCareCareAction, $time, null,
        static fn(): bool => action_token_consume_tx($uid, 'pet_'.$petCareCareAction, $petCareOnce));
    if (http_response_code() === 409) exit;
    if ($petCareCared) {
        $_SESSION['msg']=$petCareCareAction==='corm' ? 'Накормлен' : 'Напоен';
        header('Location: ?Pet');
        exit;
    }
}
echo "<div class='event'><h1>Мой Питомец</h1></div><div class='content'>
<div class='block'>";
$zags =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet_Zags` WHERE `id_user` = '$ku[id]'"));
$pet =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet` WHERE `id_user` = '$ku[id]'"));
echo'<a href="/?RatingPet">Рейтинг питомцев</a></div></div>'; 
if($pet>0)echo'<div class="block"><a href="/?PetPhoto">Сменить фото питомца</a></div>'; 
if($pet>0)echo'<div class="block"><a href="/?PetZags"class="button_one"
><font color=magenta>ЗАГС питомцев</font></a> | <a href="/?Pet&Razvod'.csrf_q().'"class="button_one"
><font color=violetred>Развод</font></a></div>'; 
// В старой схеме Grey_Pet_Zags нет участников приглашения.
$hasPetInvitation = isset($zags['kto'], $zags['komu']) && (int)$zags['komu'] === (int)$ku['id'];
if (isset($_GET['NoZags']) || isset($_GET['YesZags'])) {
    csrf_check();
    if (!$hasPetInvitation) {
        http_response_code(409);
        exit;
    }
}
if($hasPetInvitation)echo'<div class="block">Игрок '.nc($zags['kto']).' сделал вам приглашение <a href="/?Pet&NoZags'.csrf_q().'">Отклонить</a> | <a href="/?Pet&YesZags'.csrf_q().'">Принять</a></div>';

    if(isset($_GET['NoZags'])){
       db_query("DELETE FROM `Grey_Pet_Zags`  WHERE `komu` = '$ku[id]'");
  header("Location: ?Pet");

      $_SESSION['msg']='Предложения отклонено';
      exit;

}
    if(isset($_GET['YesZags'])){
             db_query("UPDATE `Grey_Pet` Set `brak` = '$ku[id]' WHERE `id_user` = '$zags[kto]'");
             db_query("UPDATE `Grey_Pet` Set `brak` = '$zags[kto]' WHERE `id_user` = '$zags[komu]'");
       db_query("DELETE FROM `Grey_Pet_Zags`  WHERE `komu` = '$ku[id]'");
  header("Location: ?Pet");

      $_SESSION['msg']='Предложения принято';
      exit;

}
    if(isset($_GET['Razvod'])  && ($pet['brak']>0)){
csrf_check();
             db_exec("UPDATE `Grey_Pet` SET `brak` = 0 WHERE `id_user` = ? AND `brak` = ?", [(int)$pet['brak'], (int)$pet['id_user']]);
             db_query("UPDATE `Grey_Pet` Set `brak` = '0' WHERE `id_user` = '$ku[id]'");
  header("Location: ?Pet");

      $_SESSION['msg']='Вы разведены';
      exit;

}
if($pet<1)echo'У вас нет питомца! <a href="/?ShopPet">Купить</a>'; ///пишем что нет питомца
if (file_exists('images/PetPhoto/'.$ku['id'].'.png'))
{
  echo "<div class='block'>Фото питомца <br><img style='width: 150px; border-radius: 5px;' src='images/PetPhoto/$ku[id].png' alt='o'></div>";

} else {
echo "";
}
if($pet>0){echo'<div class="block">Питомец<br><img src="/inc/Pet/'.$pet['id_pet'].'.png">';
           echo'<br><a href="/?SmenaPet"
>Заменить';
           echo'<br>Имя: <span class="title">'.$pet['name'].'</span><br><a href="/?Pet&name"class="button_one"
><font color=hotpink>изменить имя</font></a> за 1000 рубинов';}
if($pet['cubok']>0)echo'<br></br>';

  if($pet['cubok']>0)echo'<img width="34" height="34" src="/ImgPet/cup1.png">';
  if($pet['cubok']>2)echo'<img width="34" height="34" src="/ImgPet/cup2.png">';
  if($pet['cubok']>5)echo'<img width="34" height="34" src="/ImgPet/cup3.png">';
  if($pet['cubok']>8)echo'<img width="34" height="34" src="/ImgPet/cup4.png">';
  if($pet['cubok']>11)echo'<img width="34" height="34" src="/ImgPet/kubok5.png">';
  if($pet['cubok']>14)echo'<img width="34" height="34" src="/ImgPet/kubok6.png">';
  if($pet['cubok']>17)echo'<img width="34" height="34" src="/ImgPet/kubok7.png">';
  if($pet['cubok']>20)echo'<img width="34" height="34" src="/ImgPet/kubok8.png">';
if($pet['cubok']>23)echo'<img width="34" height="34" src="/ImgPet/kubok9.png">';
if($pet['cubok']>0)echo'<br>';

if(isset($_GET['name']) && !isset($_POST['name'])){
$petNameOnce=action_token_issue((int)$ku['id'], 'pet_name');
echo "<form method='post'>".csrf_field()."<input type='hidden' name='once' value='".$petNameOnce."'><div class='div'><label for='rules'>Введите имя:</label>
<div><textarea id='name' class='wide' rows='2' name='name'>".hsc($pet['name'])."</textarea></div>
<input type='submit' value='Сохранить'>";
}
if($pet>0){echo'<br>Опыт: <span class="title">'.$pet['rating'].'</span>';}
if($pet['corm']!=0 && $pet>0){
  $cormOnce=action_token_issue((int)$ku['id'], 'pet_corm');
  echo'<br>Питомец голоден! <br><a href="/?Pet&corm'.csrf_q().'&once='.$cormOnce.'"class="button_one"
><font color=hotpink>накормить</font></a> за 5000 рубинов';

  if($pet['time_corm']>=$time){echo"<br>До следующего кормления <font class='title'> ".time_left($pet['time_corm']-$time)."</font> ";}

}
     if($pet['water']!=0 && $pet>0){
       $waterOnce=action_token_issue((int)$ku['id'], 'pet_water');
       echo'<br>Питомца мучает жажда....! <br><a href="/?Pet&water'.csrf_q().'&once='.$waterOnce.'"class="button_one"
><font color=hotpink>напоить</font></a>
 за 5000 рубинов';
       if($pet['time_water']>=$time){echo"<br>До следующего поения  <font class='title'> ".time_left($pet['time_water']-$time)." </font>";}
     
     
     
     }
          
echo'<br><br><a href="/?Pet&cubok"class="button_one"
><font color=gold>Информация о кубках</font></a>';

                               if(isset($_GET['cubok'])){
       echo'<br><br><font class="title">Кубки вручаются за 1 место в рейтинге каждую неделю в Субботу';

 echo'<br><img width="34" height="34" src="/ImgPet/cup1.png"><br>Чемпион района (за 1 победу)';
echo'<br><img width="34" height="34" src="/ImgPet/cup2.png"><br>Чемпион города (за 3 победы)';
echo'<br><img width="34" height="34" src="/ImgPet/cup3.png"><br>Чемпион области (за 6 побед)';
echo'<br><img width="34" height="34" src="/ImgPet/cup4.png"><br>Национальный чемпион (за 9 побед)';
echo'<br><img width="34" height="34" src="/ImgPet/kubok5.png"><br>Чемпион Европы (за 12 побед)';
 echo'<br><img width="34" height="34" src="/ImgPet/kubok6.png"><br>Чемпион Азии (за 15 побед)';
echo'<br><img width="34" height="34" src="/ImgPet/kubok7.png"><br>Чемпион Мира (за 18 побед)';
echo'<br><img width="34" height="34" src="/ImgPet/kubok8.png"><br>Великий Чемпион (за 21 победу) ';
                                 echo'<br><img width="34" height="34" src="/ImgPet/kubok9.png"><br>Олимпийский Чемпион (за 24 победы)<br>По мимо кубков победитель получает 100 ключей</font>';
}
            
?>
<?php  ////подключаем конец
include_once 'inc/foot.php';
?>
