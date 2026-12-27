<?php
// Реальный claim и InnoDB; таблицы временные, данные только синтетические.
require dirname(__DIR__).'/test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/wallet.php';
require __DIR__.'/../../../inc/lib/action_token.php';
require __DIR__.'/../../../inc/lib/manual_water.php';
function update_mc($rating) {}
session_start();
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
$domain=$argv[1]; $single=$argv[2]==='single'; $mode=$argv[3];
$cellar=$domain==='cellar'; $pond=$domain==='pond';
$table=$pond?'kolhoz_ground_f':($cellar?'kolhoz_polka2':'kolhoz_ground'); $s=$cellar?'2':'';
$skill=$pond?'irregate_f':'irregate'; $time=2000000000;
$counter=$cellar?'cook_mas':'vodoley';
db_run('CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, money DECIMAL(65,6), rating DECIMAL(65,6), level INT, irregate INT, irregate_f INT, vodoley INT, cook_mas INT) ENGINE=InnoDB');
db_run("CREATE TEMPORARY TABLE `$table` (id INT PRIMARY KEY, id_user INT, `id_plant$s` INT, `soil$s` ENUM('0','1'), time BIGINT, `time_soil$s` BIGINT, `time_water$s` BIGINT) ENGINE=InnoDB");
db_run('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY, user_id INT, scope VARCHAR(128), expires BIGINT) ENGINE=InnoDB');
db_run('CREATE TEMPORARY TABLE water_marker (id INT PRIMARY KEY) ENGINE=InnoDB');
db_run('INSERT INTO kolhoz_user VALUES (3,200.125,1000,99,1,1,20,20)');
// Два готовых места: постоянное удобрение и активное временное. Остальные не поливаются.
db_run("INSERT INTO `$table` VALUES (1,3,5,'1',2000010000,0,0),(2,3,5,'0',2000010000,2000010000,0),
    (3,3,0,'1',2000010000,0,0),(4,3,5,'1',1999999999,0,0),
    (5,3,5,'0',2000010000,0,0),(6,3,5,'1',2000010000,0,2000010000),(7,4,5,'1',2000010000,0,0)");
$scope=$domain.'_water_'.($single?'single:1':'all'); $token=action_token_issue(3,$scope); $calls=0;
$authorize=static function () use (&$calls,$mode,$scope,$token): bool {
    $calls++;
    if (!action_token_consume_tx(3,$mode==='scope'?'other':$scope,$mode==='missing'?null:$token)) return false;
    db_exec('INSERT INTO water_marker VALUES (1)');
    return $mode!=='denied';
};
if ($mode==='level') db_run('UPDATE kolhoz_user SET level=0');
if ($mode==='changed_tech') db_run("UPDATE kolhoz_user SET `$skill`=2");
if ($mode==='no_tech' || $mode==='manual') db_run("UPDATE kolhoz_user SET `$skill`=0");
if ($mode==='empty') db_run("UPDATE `$table` SET `id_plant$s`=0 WHERE id_user=3");
if ($mode==='owner') db_run("UPDATE `$table` SET id_user=4 WHERE id_user=3");
if ($mode==='sql_ground') db_run("ALTER TABLE `$table` ADD CONSTRAINT water_contract_limit CHECK (id>2 OR `time_water$s`=0)");
if ($mode==='sql_rating') db_run('ALTER TABLE kolhoz_user ADD CONSTRAINT water_rating_limit CHECK (rating=1000)');
if ($mode==='sql_counter') db_run("ALTER TABLE kolhoz_user ADD CONSTRAINT water_counter_limit CHECK (`$counter`=20)");
$rows=static fn(): array => db_all("SELECT * FROM `$table` ORDER BY id"); $before=$rows();
$action=static function (?callable $callback) use ($pond,$cellar,$single,$time,$mode): array {
    $reward=$mode==='zero'?0:2; $expected=$mode==='manual'?0:1;
    if ($pond) {
        require_once __DIR__.'/../../../inc/lib/manual_pond_water.php';
        return manual_pond_water(3,$single?1:null,$time,$reward,1800,600,$callback,$expected);
    }
    return manual_water(3,$cellar,$single?1:null,$time,$reward,1800,600,$callback,$expected);
};
$error=false;
try {
    if ($mode==='outer') db_tx(static function () use ($action,$authorize,&$result) { $result=$action($authorize); return false; });
    else $result=$action($authorize);
} catch (RuntimeException $e) { $result=null; $error=true; }
$expectedRows=$before;
if (in_array($mode,['success','zero','manual'],true)) {
    foreach ($expectedRows as &$row) {
        if ((int)$row['id']<=($single?1:2)) { $row['time_water'.$s]='2000001800'; $row['time']='2000009400'; }
    }
    unset($row);
}
$after=[
    'claims'=>(int)db_val('SELECT COUNT(*) FROM kolhoz_action_claim'), 'available'=>isset($_SESSION['action_tokens'][$token]),
    'money'=>(string)db_val('SELECT money FROM kolhoz_user'), 'rating'=>(string)db_val('SELECT rating FROM kolhoz_user'),
    'watered'=>(int)db_val("SELECT COUNT(*) FROM `$table` WHERE id<=2 AND `time_water$s`>0"),
    'counter'=>(int)db_val("SELECT `$counter` FROM kolhoz_user"), 'markers'=>(int)db_val('SELECT COUNT(*) FROM water_marker'),
    'correct'=>$expectedRows===$rows(), 'unchanged'=>$before===$rows(), 'untouched'=>array_slice($before,2)===array_slice($rows(),2),
];
// Устраняем причину отказа: тот же nonce снова разрешён после rollback.
db_run('UPDATE kolhoz_user SET level=99,irregate=1,irregate_f=1');
if ($mode==='manual') db_run("UPDATE kolhoz_user SET `$skill`=0");
if ($mode==='empty') db_run("UPDATE `$table` SET `id_plant$s`=5 WHERE id<=2");
if ($mode==='owner') db_run("UPDATE `$table` SET id_user=3 WHERE id<=2");
foreach (['sql_ground'=>'water_contract_limit','sql_rating'=>'water_rating_limit','sql_counter'=>'water_counter_limit'] as $failure=>$check) {
    if ($mode===$failure) db_run('ALTER TABLE '.($failure==='sql_ground'?"`$table`":'kolhoz_user')." DROP CHECK `$check`");
}
http_response_code(200);
$retry=$action(static fn(): bool => action_token_consume_tx(3,$scope,$token)); $retryStatus=http_response_code();
// Новый цикл не разрешает повтор уже успешного действия.
db_run("UPDATE `$table` SET `time_water$s`=0, time=2000010000 WHERE id<=2");
http_response_code(200);
$replay=$action(static fn(): bool => action_token_consume_tx(3,$scope,$token));
echo json_encode(compact('result','error','calls','after','retry','retryStatus','replay')+['replayStatus'=>http_response_code()]);
session_destroy();
