<?php
declare(strict_types=1);
require_once __DIR__.'/sale_decimal.php';
require_once __DIR__.'/manual_soil.php';
require_once __DIR__.'/manual_pond_soil.php';
require_once __DIR__.'/bed_soil_choice.php';
require_once __DIR__.'/experience.php';

/**
 * Применение удобрения или корма; эффекты передаются из маршрута.
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 * @param array<string,mixed> $effects
 */
function bed_soil_apply(array $cfg, array $ku, int $time, array $effects, ?int $id, int $soilId): void
{
    csrf_check();
    $pond=$cfg['pond']; $cellar=$cfg['cellar']; $suffix=$cfg['suffix'];
    $table=$pond?'kolhoz_korm':'kolhoz_soil'.$suffix;
    $soil=db_row("SELECT `id`, `rating`, `time` FROM `$table` WHERE `id` = ?",[$soilId]) ?? ['id'=>$soilId,'rating'=>0,'time'=>0];
    $flag=$pond?'soiler_f_act':'soiler'.$suffix.'_act';
    $rat=experience_work_exact($soil['rating'], $effects, $flag, true);
    $st=$soil['time'];
    $hp=isset($effects['hp_act'])?($st/100)*$effects['hp_ps']:0;
    $mc=isset($effects['mc_hp_act'])?($st/100)*$effects['mc_hp_ps']:0;
    $machine=!empty($effects[$flag])?($st/100)*$effects[$flag]:0;
    $st=$hp+$machine+$st+$mc;
    $tokenName=$cfg['prefix'].($id===null?'_soil_all':'_soil:'.$id);
    $claim=static function () use ($ku,$tokenName,$cellar,$pond): bool {
        if (!action_token_consume_tx((int)$ku['id'],$tokenName,$_GET['once'] ?? null)) return false;
        if ($cellar) cellar_fill_initial_locked((int)$ku['id']);
        if ($pond) pond_fill_initial_locked((int)$ku['id']);
        return true;
    };
    $count=$id===null?(int)$ku[$pond?'soiler_f':'soiler'.$suffix]:null;
    [$worked,$cost,$earned,$short]=$pond
        ? manual_pond_soil((int)$ku['id'],$id,$time,$soil,$rat,$st,$count,$claim)
        : manual_soil((int)$ku['id'],$cellar,$id,$time,$soil,$rat,$st,$count,$claim);
    if (http_response_code()===409) exit;
    if ($worked) $_SESSION['rating']=$earned;
    else {
        if ($short!=='0') $_SESSION['no_money']=$short;
        echo $pond ? "<div>Подкормка недоступна. <a href='?f_myfarm'>В пруды</a></div>" : "<div>Удобрение недоступно. <a href='?{$cfg['route']}'>Вернуться</a></div>";
        include_once 'inc/foot.php';
        exit;
    }
    header('Location:?'.$cfg['route'].'&'.passgen());
    exit;
}

/**
 * @param array<string,mixed> $cfg
 * @param array<string,mixed> $ku
 * @param array<string,mixed> $effects
 */
function bed_soil_page(array $cfg, array $ku, int $time, array $effects, bool $bulk): void
{
    $route=$cfg['route']; $suffix=$cfg['suffix']; $pond=$cfg['pond']; $cellar=$cfg['cellar'];
    $action=($bulk?'soil_all':'soil').$suffix;
    if (!$bulk && isset($_GET[$action],$_GET['once']) && !isset($_GET['select'])) { csrf_check(); http_response_code(409); return; }
    if (!isset($_GET[$route],$_GET[$action])) return;
    if (!$bulk && isset($_GET['select'])) bed_soil_apply($cfg,$ku,$time,$effects,(int)$_GET[$action],(int)$_GET['select']);
    if ($bulk) {
        echo $pond?'<div class="event"><h1>Магазин корма</h1></div>':'<div class="event"><h1>Магазин удобрений</h1></div>';
        echo "<div class='content'><div class='content block'>";
        if (isset($_GET['select'])) {
            csrf_check();
            $ok=$pond?pond_soil_choose((int)$ku['id'],(int)$_GET['select'],true,$_GET['once'] ?? null):soil_choose((int)$ku['id'],$cellar,(int)$_GET['select'],true,$_GET['once'] ?? null);
            if (!$ok) {
                if (http_response_code()!==409) echo $pond?"<div>Выбор недоступен. <a href='?f_myfarm'>В пруды</a></div>":"<div>Выбор недоступен. <a href='?$route'>Вернуться</a></div>";
                exit;
            }
            $token=action_token_issue((int)$ku['id'],$cfg['prefix'].'_soil_all');
            header('Location:?'.$route.'&'.$action.csrf_q().'&once='.$token); exit;
        }
        $last=(int)$ku[$pond?'last_soil_f':'last_soil'.$suffix];
        $available=$pond?$last!=0:db_row('SELECT `id` FROM `kolhoz_soil'.$suffix.'` WHERE `id` = ?',[$last]);
        if ($available || isset($_GET['once'])) bed_soil_apply($cfg,$ku,$time,$effects,null,$last);
        $token=action_token_issue((int)$ku['id'],$cfg['prefix'].'_soil_choose');
        bed_soil_list($cfg,$ku,$action,$token,false); return;
    }
    $id=intval($_GET[$action]); $table=$cfg['table'];
    if ($id==NULL) return;
    $ground=db_row("SELECT * FROM `$table` WHERE `id` = ? AND `id_user` = ?",[$id,$ku['id']]);
    if (!$ground) return;
    echo $pond?'<div class="event"><h1>Магазин корма</h1></div>':'<div class="event"><h1>Магазин удобрений</h1></div>';
    echo "<div class='content'>"; echo "<div class='content block'>";
    $plantColumn=$cfg['plant_column']; $plantTable=$cfg['catalog'];
    $plant=db_row("SELECT * FROM `$plantTable` WHERE `id` = ?", [(int)$ground[$plantColumn]]);
    if (!($ground['soil'.$suffix]==0 && $ground['time_soil'.$suffix]<=$time && $ground[$plantColumn]!=0 && $ground['time']>$time)) return;
    if ($cellar && !$plant) { echo "<div class='content'>Неизвестная заготовка</div>"; include_once 'inc/foot.php'; exit; }
    $token=action_token_issue((int)$ku['id'],$cfg['prefix'].'_soil:'.(int)$ground['id']);
    $image=$pond?hsc(catalog_image('fish',$plant['id'])):($cellar?hsc(catalog_image('recipes',$plant['id'])):"images/plants/$plant[id].png");
    $label=$pond?'Вылов':'Урожай';
    echo "<div><img width='48' height='48' src='$image' alt='o' class='portrait'><div class='title'>".hsc($plant['name'])."</div><div class='small minor'>($label через <span>".time_left($ground['time']-$time)."</span>)</div><div style='clear:both'></div></div>";
    bed_soil_list($cfg,$ku,$action.'='.$ground['id'],$token,false);
}
