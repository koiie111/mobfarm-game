<?php


if($ku['id']==175){echo'У вас заблокирована возможность использования питомца'; ///пишем что нет питомца

include_once 'inc/foot.php';
                   exit;}
$pet =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet` WHERE `id_user` = '$ku[id]'"));


echo "<div class='event'><h1>заменить питомца</h1></div><div class='content'>
<div class='block'>";
if($pet<0){echo'У вас нет питомца!'; ///пишем что нет питомца
          include_once 'inc/foot.php';
           exit();

          }
echo'Стоимость смены питомца: 1.000 рубинов';
echo'<br> <img src="/inc/Pet/1.png"><a href="/?SmenaPet&1">заменить</a><br>';
echo'<br> <img src="/inc/Pet/2.png"><a href="/?SmenaPet&2">заменить</a> <br>';
echo'<br> <img src="/inc/Pet/3.png"><a href="/?SmenaPet&3">заменить</a> <br>';
echo'<br> <img src="/inc/Pet/4.png"><a href="/?SmenaPet&4">заменить</a> <br>';
echo'<br> <img src="/inc/Pet/5.png"><a href="/?SmenaPet&5">заменить</a> <br>';



/////покупка с технической стороны///
if(isset($_GET['1']) && ($ku['rubies']>1000)){
       db_query("UPDATE `Grey_Pet` SET `id_pet` = '1' WHERE `id_user` = '$ku[id]'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '1000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы заменили  питомца';

}


/////покупка с технической стороны///
if(isset($_GET['2']) && ($ku['rubies']>1000)){
       db_query("UPDATE `Grey_Pet` SET `id_pet` = '2' WHERE `id_user` = '$ku[id]'");

  db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '1000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы заменили  питомца';

}


/////покупка с технической стороны///
if(isset($_GET['3']) && ($ku['rubies']>1000)){
       db_query("UPDATE `Grey_Pet` SET `id_pet` = '3' WHERE `id_user` = '$ku[id]'");

  db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '1000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы заменили  питомца';

}


/////покупка с технической стороны///
if(isset($_GET['4']) && ($ku['rubies']>1000)){
       db_query("UPDATE `Grey_Pet` SET `id_pet` = '4' WHERE `id_user` = '$ku[id]'");

  db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '1000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы заменили  питомца';

}


/////покупка с технической стороны///
if(isset($_GET['5']) && ($ku['rubies']>1000)){
       db_query("UPDATE `Grey_Pet` SET `id_pet` = '5' WHERE `id_user` = '$ku[id]'");

  db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '1000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы заменили  питомца';

}

 ////подключаем конец
include_once 'inc/foot.php';
?>