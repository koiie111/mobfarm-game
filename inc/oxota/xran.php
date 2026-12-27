<?php
require_once 'inc/lib/action_token.php';

echo "<div class='block'>";
$user=$ku;

if(!isset($ku)){
header("Location:/");
exit;
}
$arr=db_fetch_array(db_query("SELECT * FROM `oxota` WHERE `ids`='$user[id]'"));
if (!$arr) {
    echo "<div>Сначала начните охоту. <a href='?ohota_index'>Охота</a></div></div>";
    include_once 'inc/foot.php';
    exit;
}
$exchangeOnce = '<input type="hidden" name="once" value="'.action_token_issue((int)$user['id'], 'hunt_exchange').'">';
if ($arr['lok']==1)
{

echo "<center><img src='zver/1r/1.png'>";
echo "<center>$arr[zver_a] из 50\n <br/>\n";
if($arr['zver_a']<=49){
}else{
echo '<form action="?ohota_prod_zver&action=1" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<center><img src='zver/1r/2.png'>";
echo "<center>$arr[zver_b] из 40\n <br/>\n";
if($arr['zver_b']<=39){
}else{
echo '<form action="?ohota_prod_zver&action=2" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<center><img src='zver/1r/3.png'>";
echo "<center>$arr[zver_c] из 10<br >\n";
if($arr['zver_c']<=9){
}else{
echo '<form action="?ohota_prod_zver&action=3" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<hr/><br/>";

echo "<img src='zver/1r/4.png'>";
echo "<center>$arr[zver_d] из 6<br >\n";

if($arr['zver_d']<=5){
}else{
echo '<form action="?ohota_prod_zver&action=4" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/1r/5.png'>";
echo "<center>$arr[zver_e] из 3<br >\n";
if($arr['zver_e']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=5" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/1r/6.png'>";
echo "<center>$arr[zver_f] из 3<br >\n";
if($arr['zver_f']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=6" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<hr/><br/>";

echo "<img src='zver/1r/7.png'>";
echo "<center>$arr[zver_h] из 3<br >\n";
if($arr['zver_h']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=7" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/1r/8.png'>";
echo "<center>$arr[zver_i] из 3<br >\n";
if($arr['zver_i']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=8" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/1r/9.png'>";
echo "<center>$arr[zver_j] из 3<br> \n";
if($arr['zver_j']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=9" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

}

// Это вывод зверей с 2 локации....
if ($arr['lok']==2)
{
echo "<center>";
echo "<img src='zver/2r/1.png'>";
echo "<center>$arr[zver_a] из 50<br >\n";
if($arr['zver_a']<=49){
}else{
echo '<form action="?ohota_prod_zver&action=1" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<img src='zver/2r/2.png'>";
echo "<center>$arr[zver_b] из 40<br >\n";
if($arr['zver_b']<=39){
}else{
echo '<form action="?ohota_prod_zver&action=2" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/2r/3.png'>";
echo "<center>$arr[zver_c] из 10<br >\n";
if($arr['zver_c']<=9){
}else{
echo '<form action="?ohota_prod_zver&action=3" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<hr/><br/>";

echo "<img src='zver/2r/4.png'>";
echo "<center>$arr[zver_d] из 6<br >\n";

if($arr['zver_d']<=5){
}else{
echo '<form action="?ohota_prod_zver&action=4" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/2r/5.png'>";
echo "<center>$arr[zver_e] из 3<br >\n";
if($arr['zver_e']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=5" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/2r/6.png'>";
echo "<center>$arr[zver_f] из 3<br >\n";
if($arr['zver_f']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=6" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<hr/><br/>";

echo "<img src='zver/2r/7.png'>";
echo "<center>$arr[zver_h] из 3<br >\n";
if($arr['zver_h']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=7" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/2r/8.png'>";
echo "<center>$arr[zver_i] из 3<br >\n";
if($arr['zver_i']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=8" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/2r/9.png'>";
echo "<center>$arr[zver_j] из 3<br/>\n";
if($arr['zver_j']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=9" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "</center>";
}
// Это вывод зверей с 3 локации....
if ($arr['lok']==3)
{
echo "<center><img src='zver/3r/1.png'>";
echo "<center>$arr[zver_a] из 50<br >\n";
if($arr['zver_a']<=49){
}else{
echo '<form action="?ohota_prod_zver&action=1" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<img src='zver/3r/2.png'>";
echo "<center>$arr[zver_b] из 40<br >\n";
if($arr['zver_b']<=39){
}else{
echo '<form action="?ohota_prod_zver&action=2" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/3r/3.png'>";
echo "<center>$arr[zver_c] из 10<br >\n";
if($arr['zver_c']<=9){
}else{
echo '<form action="?ohota_prod_zver&action=3" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "<hr/><br/>";

echo "<img src='zver/3r/4.png'>";
echo "<center>$arr[zver_d] из 6<br >\n";

if($arr['zver_d']<=5){
}else{
echo '<form action="?ohota_prod_zver&action=4" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/3r/5.png'>";
echo "<center>$arr[zver_e] из 3<br >\n";
if($arr['zver_e']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=5" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/3r/6.png'>";
echo "<center>$arr[zver_f] из 3<br >\n";
if($arr['zver_f']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=6" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<hr/><br/>";

echo "<img src='zver/3r/7.png'>";
echo "<center>$arr[zver_h] из 3<br >\n";
if($arr['zver_h']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=7" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/3r/8.png'>";
echo "<center>$arr[zver_i] из 3<br >\n";
if($arr['zver_i']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=8" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}

echo "<img src='zver/3r/9.png'>";
echo "<center>$arr[zver_j] из 3<br >\n";
if($arr['zver_j']<=2){
}else{
echo '<form action="?ohota_prod_zver&action=9" method="POST">'.csrf_field().$exchangeOnce.'<input type="submit" name="" value="Обменять" /></form></center>';
}
echo "</div>";
}
echo "<div class='block'><a href='?ohota_index&id=$user[id]'>Назад</a></div></div>";
include_once 'inc/foot.php';
?>