<?php
namespace CatSeedHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    require_once __DIR__.'/../../../inc/lib/experience.php';
    function random_int($min, $max): int { return array_shift($GLOBALS['draws']) ?? $min; }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function action_token_issue($uid,$scope): string { return str_repeat('0',64); }
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function update_mc($value): void {}
    function time_left($value): string { return (string)$value; }
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    $mode=$argv[1] ?? '';
    $result=[];
    \db_tx(function () use ($mode, &$result) {
        $time=2000000000;
        $cols=['time_shmel','time_yastreb','time_drakon','scarecrow_time','vetriak_time','hydropinics_time'];
        $set=implode(', ',array_map(static fn($c)=>"`$c`=2000000100",$cols));
        \db_query("UPDATE kolhoz_user SET level=1, money='1000', rubies='100', rating='0', hydropinics_type=100, $set WHERE id=3");
        if ($mode==='vetriak_expired') \db_query('UPDATE kolhoz_user SET vetriak_time=0 WHERE id=3');
        $ku=\db_row('SELECT id,level,money,rubies,rating,time_shmel,time_yastreb,time_drakon,scarecrow_time,vetriak_time,hydropinics_time,hydropinics_type FROM kolhoz_user WHERE id=3');
        $GLOBALS['ku'] =& $ku;
        if ($mode==='drakon_act') $drakon_act=1;
        if ($mode==='school_act') $school_act=1;
        if ($mode==='sc_act') $sc_act=1;
        if ($mode==='vtr_act') $vtr_act=1;
        if ($mode==='lib_act') $lib_act=1;
        if ($mode==='dexp') $dexp=1;
        if ($mode==='null_flag') $drakon_act=null;
        $slots=['time_shmel'=>2,'time_yastreb'=>3,'time_drakon'=>4,'scarecrow_time'=>5,'vetriak_time'=>6,'hydropinics_time'=>7];
        $GLOBALS['draws']=array_fill(0,8,0);
        if (isset($slots[$mode])) $GLOBALS['draws'][$slots[$mode]]=10;
        if ($mode==='vetriak_expired') $GLOBALS['draws'][$slots['vetriak_time']]=10;
        $_GET=['start'=>1]; $_SESSION=[];
        $source=file_get_contents(__DIR__.'/../../../inc/kot.php');
        $source=str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/experience.php';"], '', $source);
        ob_start();
        try { eval('namespace CatSeedHarness; ?>'.$source); } finally { ob_end_clean(); }
        $result=\db_row('SELECT money,rubies,rating,time_shmel,time_yastreb,time_drakon,scarecrow_time,vetriak_time,hydropinics_time,hydropinics_type FROM kolhoz_user WHERE id=3');
        return false; // Откат любых изменений анонимной фикстуры.
    });
    echo json_encode($result, JSON_THROW_ON_ERROR);
}
