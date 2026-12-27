<?php
namespace SlotRaceHarness {
    function cellar_fill_initial_locked(int $uid): void {}
    function action_token_consume_tx(int $uid,string $scope,mixed $token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; }
    function wallet_spend($uid,$currency,$amount) { $u='slot_user_'.$GLOBALS['suffix']; return \db_exec("UPDATE `$u` SET `rubies`=`rubies`-? WHERE `id`=? AND `rubies`>=?",[$amount,$uid,$amount])===1; }
    function db_val($sql,array $params=[]) {
        if (str_starts_with($sql,'SELECT COUNT(*) FROM `slot_ground_')) return \db_result(db_querll($sql,$params), 0);
        return \db_val($sql,$params);
    }
    function db_querll($sql,array $params=[]) {
        $result=\db_query($sql,$params);
        if (!$GLOBALS['waited'] && str_starts_with($sql,'SELECT COUNT(*) FROM `slot_ground_')) {
            $GLOBALS['waited']=true; file_put_contents($GLOBALS['barrier'].'/'.getmypid(),'ready');
            $deadline=microtime(true)+5; while(count(glob($GLOBALS['barrier'].'/*'))<2 && microtime(true)<$deadline) usleep(1000);
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    [$script,$suffix,$GLOBALS['barrier'],$kind]=$argv;
    if (!preg_match('/^[a-f0-9]{12}$/D',$suffix)) throw new \RuntimeException('Неверный суффикс');
    $GLOBALS['suffix']=$suffix; $GLOBALS['waited']=false; $u='slot_user_'.$suffix; $g='slot_ground_'.$suffix;
    $ku=\db_row("SELECT * FROM `$u` WHERE `id`=3"); $GLOBALS['ku'] =& $ku; $_SESSION=[];
    $actions=['farm'=>['new_ground','new_ground','kolhoz_ground'], 'cellar'=>['new_polka2','new_polka2','kolhoz_polka2'], 'pet'=>['new_petground','new_petground','kolhoz_petground'], 'tree'=>['new_treeground','new_petground','kolhoz_treeground']];
    [$file,$param,$table]=$actions[$kind]; $_GET=[$param=>1,'ok'=>1];
    $replace=['kolhoz_user'=>$u,$table=>$g];
    $source=file_get_contents(__DIR__.'/../../../inc/'.$file.'.php');
    if ($kind==='farm' || $kind==='cellar') {
        require_once dirname(__DIR__).'/bed_source.php';
        $source=test_bed_source($source, 'purchase');
        $source=str_replace("bed_config('".($kind==='farm'?'ground':'polka2')."')", "array_replace(bed_config('".($kind==='farm'?'ground':'polka2')."'), ['table'=>'".$g."'])", $source);
    }
    if ($kind==='pet' || $kind==='tree') {
        $helperName=$kind.'ground_purchase.php';
        $helper=file_get_contents(__DIR__.'/../../../inc/lib/'.$helperName);
        $helper=preg_replace('/require_once[^;]+;/', '', $helper);
        eval('declare(strict_types=1); namespace SlotRaceHarness; ?>'.str_replace(['declare(strict_types=1);',...array_keys($replace)],['',...array_values($replace)],$helper));
        $source=str_replace("require_once 'inc/lib/".$helperName."';",'', $source);
    }
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    $helperPath=__DIR__.'/../../../inc/lib/manual_ground_purchase.php';
    if (is_file($helperPath)) {
        $helper=file_get_contents($helperPath); eval('declare(strict_types=1); namespace SlotRaceHarness; ?>'.str_replace(['declare(strict_types=1);',...array_keys($replace)],['',...array_values($replace)],$helper));
        $source=str_replace("require_once 'inc/lib/manual_ground_purchase.php';",'', $source);
    }
    eval('namespace SlotRaceHarness; ?>'.str_replace(array_keys($replace),array_values($replace),$source));
}
