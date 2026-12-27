<?php
require dirname(__DIR__).'/test_db_guard.php';
if (getenv('MIGRATED_ECONOMY_TEST') !== '1') throw new RuntimeException('Нужна отдельная мигрированная тестовая БД');
require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/manual_harvest.php'; require_once __DIR__.'/../../../inc/lib/worker_experience.php';
require_once __DIR__.'/../../../inc/lib/plant_availability.php';
function update_mc($n) {}
if (!db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test')) throw new RuntimeException('Не удалось подключиться');
$script=$argv[1] ?? ''; $failure=($argv[2] ?? '')==='fail';
if (!in_array($script,['g2','g3'],true)) throw new InvalidArgumentException('Неверный cron');
$uid=1800000000+random_int(0,10000000); $plantId=$uid; $time=time(); $trigger='test_journal_'.$uid; $root=dirname(__DIR__,3);
function mustCron(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
try {
    mustCron(db_exec("INSERT INTO `kolhoz_user` SET `id`=?, `nick`=?, `password`='fixture', `status`='0', `money`=200, `rating`=1000, `level`=10, `gardener`=?, `garden_time`=?, `sadovod`=0", [$uid,'cr_'.$uid,(int)substr($script,1),$time+5000])===1,'fixture user');
    mustCron(db_exec("INSERT INTO `kolhoz_plant` SET `id`=?, `name`='fixture', `cena`=10, `rating`=2, `time`=10000, `time_soil`=600, `level`=1, `count`=10",[$plantId])===1,'fixture plant');
    mustCron(db_exec("INSERT INTO `kolhoz_ground` SET `id`=?, `id_user`=?, `id_plant`=?, `cultivator`='1', `soil`='0', `time`=?",[$uid,$uid,$plantId,$time-1])===1,'fixture ground');
    if ($failure) mustCron(db_query("CREATE TRIGGER `$trigger` BEFORE INSERT ON `kolhoz_journal` FOR EACH ROW BEGIN IF NEW.`id_user`=$uid THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test journal failure'; END IF; END")===true,'test trigger');
    $source=file_get_contents($root.'/_cron/'.$script.'.php');
    // Убираем только известные bootstrap-заголовки: тест уже подключил именно test DB и helpers.
    foreach (["require_once __DIR__ . '/../inc/lib/plant_availability.php';", "include_once dirname(__FILE__).'/guard.php';", "require_once dirname(__FILE__).'/../inc/lib/manual_harvest.php';", "require_once __DIR__ . '/../inc/bootstrap.php';", "require_once __DIR__ . '/../inc/lib/worker_experience.php';", 'bootstrap_cli();'] as $header) {
        mustCron(substr_count($source,$header)===1,'unexpected cron header');
        $source=str_replace($header,'',$source);
    }
    $tech="include __DIR__ . '/tehnika.php';";
    mustCron(substr_count($source,$tech)===1,'unexpected technology include');
    $source=str_replace($tech,'include '.var_export($root.'/_cron/tehnika.php',true).';',$source);
    $selector="AND `garden_time` > '\$time' ";
    mustCron(substr_count($source,$selector)===1,'unexpected cron selector');
    $source=str_replace($selector,$selector."AND `id` = '$uid' ",$source);
    // Ограничение uid действует только на этом анонимном стенде; остальной код cron исполняется как есть.
    mustCron(str_contains($source,"AND `id` = '$uid'"),'test cron isolation');
    $gos=['id_plant'=>0,'type'=>'']; $mc=null; chdir($root.'/_cron'); $thrown=false;
    try { eval('?>'.$source); } catch (RuntimeException $e) { $thrown=true; }
    if ($failure) {
        mustCron($thrown,'journal error must throw');
        mustCron((int)db_val('SELECT `id_plant` FROM `kolhoz_ground` WHERE `id`=?',[$uid])===$plantId,'ground rollback');
        mustCron((int)db_val('SELECT COUNT(*) FROM `kolhoz_warehouse` WHERE `id_user`=?',[$uid])===0,'stock rollback');
        mustCron((int)db_val('SELECT `sadovod` FROM `kolhoz_user` WHERE `id`=?',[$uid])===0,'counter rollback');
    } else {
        mustCron(!$thrown,'cron success');
        mustCron((int)db_val('SELECT `id_plant` FROM `kolhoz_ground` WHERE `id`=?',[$uid])===0,'ground cleared');
        mustCron((int)db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id_user`=?',[$uid])===10,'stock credited');
        mustCron((int)db_val('SELECT `sadovod` FROM `kolhoz_user` WHERE `id`=?',[$uid])===10,'counter credited');
        $journal=db_row('SELECT `works`, `garden` FROM `kolhoz_journal` WHERE `id_user`=?',[$uid]);
        mustCron($journal && $journal['works']==='собрал урожай в амбар' && $journal['garden']===($script==='g2'?'Казимир':'Ярило'),'journal text');
        mustCron(db_exec('INSERT INTO `kolhoz_journal` SET `id_user`=?, `works`=?, `garden`=?, `time`=?',[$uid,'тест 🌻','сад',$time])===1,'emoji insert');
        mustCron(db_val('SELECT `works` FROM `kolhoz_journal` WHERE `id_user`=? ORDER BY `id` DESC LIMIT 1',[$uid])==='тест 🌻','emoji read');
    }
    echo "OK real migrated cron $script ".($failure?'rollback':'success')."\n";
} finally {
    if ($failure) db_query("DROP TRIGGER IF EXISTS `$trigger`");
    db_exec('DELETE FROM `kolhoz_journal` WHERE `id_user`=?',[$uid]); db_exec('DELETE FROM `kolhoz_warehouse` WHERE `id_user`=?',[$uid]);
    db_exec('DELETE FROM `kolhoz_ground` WHERE `id_user`=?',[$uid]); db_exec('DELETE FROM `kolhoz_plant` WHERE `id`=?',[$plantId]); db_exec('DELETE FROM `kolhoz_user` WHERE `id`=?',[$uid]);
}
