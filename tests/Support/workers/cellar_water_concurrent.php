<?php
namespace {
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    require __DIR__.'/../../../inc/lib/manual_water.php';
    require __DIR__.'/../../../inc/lib/action_token.php';
    function update_mc($rating) {}
    db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    session_start();
    $single=$argv[1]==='single'; $id=(int)$argv[2];
    $ku=db_row('SELECT id,irregate FROM kolhoz_user WHERE id=2');
    $GLOBALS['ku']=$ku;
    $time=time();
    $_GET=['mycellar'=>1,$single?'water2':'water_all2'=>$id,
        'once'=>action_token_issue(2,$single?'cellar_water_single':'cellar_water_all')];
    // Стартовый барьер: оба процесса держат разные сессии и уже получили nonce.
    echo "ready\n"; flush();
    if (trim((string)fgets(STDIN))!=='go') exit(1);
    $source=file_get_contents(__DIR__.'/../../../inc/'.($single?'water2':'water_all2').'.php');
    require_once dirname(__DIR__).'/bed_source.php';
    require_once __DIR__.'/../../../inc/lib/cellar_initialization.php';
    $source=test_bed_source($source, 'water');
    $source=str_replace('exit;','return;',$source);
    ob_start();
    eval('namespace CellarWaterConcurrent; ?>'.$source);
    ob_end_clean();
    echo json_encode(['claim'=>(int)db_val('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$_GET['once'])]),
        'available'=>isset($_SESSION['action_tokens'][$_GET['once']])]);
    session_destroy();
}
namespace CellarWaterConcurrent {
    // У погреба нет выдачи ссылок полива. Проверяем include, не выдавая это за штатный HTTP.
    function csrf_check() {}
    function passgen() { return 'test'; }
}
