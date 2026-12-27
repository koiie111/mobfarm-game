<?php
declare(strict_types=1);
require dirname(__DIR__).'/test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/action_token.php';
[$script,$dir,$id,$token]=$argv;
session_save_path($dir);
session_id($id);
session_start();
$_SESSION['action_tokens'][$token]=['uid'=>3,'scope'=>'buy_plant','expires'=>time()+600];
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
file_put_contents($dir.'/ready_'.$id,'1');
$deadline=microtime(true)+10;
while (count(glob($dir.'/ready_*'))<2 && microtime(true)<$deadline) usleep(1000);
if (count(glob($dir.'/ready_*'))<2) throw new RuntimeException('Нет второго участника');
$accepted=db_tx(static function () use ($token) {
    if (!action_token_consume_tx(3,'buy_plant',$token)) return false;
    usleep(250000);
    return true;
});
echo $accepted ? 'ok' : (string)http_response_code();
session_write_close();
