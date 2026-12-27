<?php
// Настоящие транзакции/claim; все таблицы временные и анонимные.
require dirname(__DIR__).'/test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/wallet.php';
require __DIR__.'/../../../inc/lib/sale_decimal.php';
require __DIR__.'/../../../inc/lib/manual_soil.php';
require __DIR__.'/../../../inc/lib/action_token.php';
function update_mc($rating) {}
session_start();
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
$cellar=$argv[1]==='cellar'; $single=$argv[2]==='single'; $mode=$argv[3];
$table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':'';
$skill='soiler'.$suffix; $last='last_soil'.$suffix; $time=2000000000;
db_run("CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, money DECIMAL(65,6), rating DECIMAL(65,6), level INT, `$skill` INT, `$last` INT, agronom INT) ENGINE=InnoDB");
db_run("CREATE TEMPORARY TABLE `$table` (id INT PRIMARY KEY, id_user INT, `id_plant$suffix` INT, `soil$suffix` INT, time BIGINT, `time_soil$suffix` BIGINT) ENGINE=InnoDB");
db_run("CREATE TEMPORARY TABLE `kolhoz_soil$suffix` (id INT PRIMARY KEY, cena INT, rating INT, time INT, level INT) ENGINE=InnoDB");
db_run("CREATE TEMPORARY TABLE `kolhoz_plant$suffix` (id INT PRIMARY KEY) ENGINE=InnoDB");
db_run('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY, user_id INT, scope VARCHAR(128), expires BIGINT) ENGINE=InnoDB');
db_run('INSERT INTO kolhoz_user VALUES (3,200,1000,30,1,1,20)');
db_run("INSERT INTO `$table` VALUES (1,3,5,0,2000010000,0),(2,3,5,0,2000010000,0)");
db_run("INSERT INTO `kolhoz_soil$suffix` VALUES (1,10,2,600,1)");
db_run("INSERT INTO `kolhoz_plant$suffix` VALUES (5)");
$soil=db_row("SELECT * FROM `kolhoz_soil$suffix`");
$scope=($cellar?'cellar':'farm').'_soil_'.($single?'single:1':'all');
$token=action_token_issue(3,$scope); $calls=0;
$authorize=static function () use (&$calls,$mode,$scope,$token): bool {
    $calls++;
    $ok=action_token_consume_tx(3,$mode==='scope'?'other':$scope,$mode==='missing'?null:$token);
    return $ok && $mode!=='denied';
};
if ($mode==='level') db_run('UPDATE kolhoz_user SET level=0');
if ($mode==='empty') db_run("UPDATE `$table` SET `id_plant$suffix`=0");
if ($mode==='low') db_run('UPDATE kolhoz_user SET money=1.125');
if ($mode==='sql') db_run("ALTER TABLE `$table` ADD CONSTRAINT soil_contract_limit CHECK (`soil$suffix`=0)");
$error=false;
try { $result=manual_soil(3,$cellar,$single?1:null,$time,$soil,2,600,1,$authorize); }
catch (RuntimeException $e) { $result=null; $error=true; }
$after=[
    'claims'=>(int)db_val('SELECT COUNT(*) FROM kolhoz_action_claim'),
    'available'=>isset($_SESSION['action_tokens'][$token]),
    'money'=>(string)db_val('SELECT money FROM kolhoz_user'),
    'rating'=>(string)db_val('SELECT rating FROM kolhoz_user'),
    'count'=>(int)db_val("SELECT COUNT(*) FROM `$table` WHERE `soil$suffix`=1"),
    'agronom'=>(int)db_val('SELECT agronom FROM kolhoz_user'),
];
// Отказ/ошибка допускают retry того же токена после устранения причины.
if ($mode==='level') db_run('UPDATE kolhoz_user SET level=30');
if ($mode==='empty') db_run("UPDATE `$table` SET `id_plant$suffix`=5");
if ($mode==='low') db_run('UPDATE kolhoz_user SET money=200');
if ($mode==='sql') db_run("ALTER TABLE `$table` DROP CHECK soil_contract_limit");
http_response_code(200);
$retry=manual_soil(3,$cellar,$single?1:null,$time,$soil,2,600,1,
    static fn(): bool => action_token_consume_tx(3,$scope,$token));
$retryStatus=http_response_code();
// Новый цикл не разрешает повтор уже использованного claim.
db_run("UPDATE `$table` SET `soil$suffix`=0");
http_response_code(200);
$replay=manual_soil(3,$cellar,$single?1:null,$time,$soil,2,600,1,
    static fn(): bool => action_token_consume_tx(3,$scope,$token));
echo json_encode(compact('result','error','calls','after','retry','retryStatus','replay')+['replayStatus'=>http_response_code()]);
session_destroy();
