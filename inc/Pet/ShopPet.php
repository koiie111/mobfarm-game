<?php


if($ku['id']==175){echo'У вас заблокирована возможность использования питомца'; ///пишем что нет питомца

include_once 'inc/foot.php';
                   exit;}
$pet =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet` WHERE `id_user` = '$ku[id]'"));


echo "<div class='event'><h1>Купить питомца</h1></div><div class='content'>
<div class='block'>";
if($pet>0){echo'У вас уже есть питомец!'; ///пишем что нет питомца
          include_once 'inc/foot.php';
           exit();

          }
echo'При покупке питомца вы будете получать 20 евро каждый день<br>';
echo'Стоимость питомца: 5.000рубинов';
echo'<br> <img src="/inc/Pet/1.png"><a href="/?ShopPet&1">купить</a> навсегда<br>';
echo'<br> <img src="/inc/Pet/2.png"><a href="/?ShopPet&2">купить</a> навсегда<br>';
echo'<br> <img src="/inc/Pet/3.png"><a href="/?ShopPet&3">купить</a> навсегда<br>';
echo'<br> <img src="/inc/Pet/4.png"><a href="/?ShopPet&4">купить</a> навсегда<br>';
echo'<br> <img src="/inc/Pet/5.png"><a href="/?ShopPet&5">купить</a> навсегда<br>';



/////покупка с технической стороны///
if(isset($_GET['1']) && ($ku['rubies']>5000)){
       db_query("INSERT INTO `Grey_Pet` SET `id_user` = '$ku[id]', `id_pet` = '1', `water` = '10' , `corm` = '10', `level` = '1', `name` = 'Безымянный', `rating` = '0'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '5000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы купили нового питомца';

}


/////покупка с технической стороны///
if(isset($_GET['2']) && ($ku['rubies']>5000)){
       db_query("INSERT INTO `Grey_Pet` SET `id_user` = '$ku[id]', `id_pet` = '2', `water` = '10' , `corm` = '10', `level` = '1', `name` = 'Безымянный', `rating` = '0'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '5000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы купили нового питомца';

}


/////покупка с технической стороны///
if(isset($_GET['3']) && ($ku['rubies']>5000)){
       db_query("INSERT INTO `Grey_Pet` SET `id_user` = '$ku[id]', `id_pet` = '3', `water` = '10' , `corm` = '10', `level` = '1', `name` = 'Безымянный', `rating` = '0'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '5000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы купили нового питомца';

}


/////покупка с технической стороны///
if(isset($_GET['4']) && ($ku['rubies']>5000)){
       db_query("INSERT INTO `Grey_Pet` SET `id_user` = '$ku[id]', `id_pet` = '4', `water` = '10' , `corm` = '10', `level` = '1', `name` = 'Безымянный', `rating` = '0'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '5000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы купили нового питомца';

}


/////покупка с технической стороны///
if(isset($_GET['5']) && ($ku['rubies']>5000)){
       db_query("INSERT INTO `Grey_Pet` SET `id_user` = '$ku[id]', `id_pet` = '5', `water` = '10' , `corm` = '10', `level` = '1', `name` = 'Безымянный', `rating` = '0'");
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` -  '5000', `pet` = '1' WHERE `id` = '$ku[id]'");

  header("Location: ?Pet");

      $_SESSION['msg']='Вы купили нового питомца';

}

 ////подключаем конец
include_once 'inc/foot.php';
?>