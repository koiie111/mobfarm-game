<?php
declare(strict_types=1);

require dirname(__DIR__).'/test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/wallet.php';
require __DIR__.'/../../../inc/lib/action_token.php';
require __DIR__.'/../../../inc/lib/manual_harvest.php';

db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
session_start();
$domain=$argv[1] ?? '';
$mode=$argv[2] ?? '';
if (!in_array($domain, ['farm','pond'], true) || !in_array($mode, ['new','empty_own','empty_purchased','empty_unknown','own','purchased','unknown','rollback'], true)) {
    throw new InvalidArgumentException('Неверный тестовый сценарий');
}
$pond=$domain === 'pond';
$ground=$pond ? 'kolhoz_ground_f' : 'kolhoz_ground';
$catalog=$pond ? 'kolhoz_fish' : 'kolhoz_plant';
db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `sadovod` INT NOT NULL DEFAULT 0, `harvester` INT NOT NULL DEFAULT 1, `harvester_f` INT NOT NULL DEFAULT 1) ENGINE=InnoDB');
db_query("CREATE TEMPORARY TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `time` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1')) ENGINE=InnoDB");
db_query("CREATE TEMPORARY TABLE `$catalog` (`id` INT PRIMARY KEY, `count` INT, `time_soil` INT) ENGINE=InnoDB");
db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `arena` ENUM('0','1'), `fish` TINYINT NOT NULL DEFAULT 0, `shop` TINYINT NULL) ENGINE=InnoDB");
db_query('INSERT INTO `kolhoz_user` (`id`) VALUES (3)');
db_query("INSERT INTO `$ground` VALUES (1,3,5,0,'0','0')");
db_query("INSERT INTO `$catalog` VALUES (5,10,300)");
// Отдельная арена сохраняется; для пруда дополнительно защищён запас другого вида.
db_query("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`fish`,`shop`) VALUES (3,5,77,'1',0,1)");
if ($pond) db_query("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`fish`,`shop`) VALUES (3,5,66,'0',0,1)");
if ($mode !== 'new') {
    $shop=match ($mode) { 'own','empty_own'=>0, 'purchased','empty_purchased','rollback'=>1, default=>null };
    $count=str_starts_with($mode,'empty_') ? 0 : 5;
    db_exec("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`fish`,`shop`) VALUES (3,5,?,'0',?,?)", [$count,(int)$pond,$shop]);
}
if ($mode === 'rollback') db_query("ALTER TABLE `$ground` ADD CONSTRAINT `test_origin_rollback` CHECK (`id_plant` = 5)");
$token=action_token_issue(3,'test_harvest_origin');
$failed=false;
try {
    if ($pond) $result=manual_pond_harvest(3,1,time(),[]);
    else $result=manual_farm_harvest(3,1,time(),[],[],null,false,true,
        static fn(): bool => action_token_consume_tx(3,'test_harvest_origin',$token));
} catch (Throwable $e) {
    if ($mode !== 'rollback') throw $e;
    $failed=true; $result=null;
}
$row=db_row("SELECT `count`,`shop`,`arena`,`fish` FROM `kolhoz_warehouse` WHERE `id_user`=3 AND `id_plant`=5 AND `arena`='0' AND `fish`=?", [(int)$pond]);
$eligible=db_val("SELECT COUNT(*) FROM `kolhoz_warehouse` WHERE `id_user`=3 AND `id_plant`=5 AND `arena`='0' AND `fish`=? AND `shop` <> '1'", [(int)$pond]);
$sentinel=db_val("SELECT `count` FROM `kolhoz_warehouse` WHERE `id_user`=3 AND `id_plant`=5 AND `arena`='1'");
$otherFish=$pond ? db_val("SELECT `count` FROM `kolhoz_warehouse` WHERE `id_user`=3 AND `id_plant`=5 AND `arena`='0' AND `fish`=0") : null;
$claims=db_val('SELECT COUNT(*) FROM `kolhoz_action_claim` WHERE `token_hash`=UNHEX(?)', [hash('sha256',$token)]);
echo json_encode(['result'=>$result,'failed'=>$failed,'row'=>$row,'eligible'=>(int)$eligible,'ground'=>(int)db_val("SELECT `id_plant` FROM `$ground` WHERE `id`=1"),'sentinel'=>(int)$sentinel,'otherFish'=>$otherFish===null ? null : (int)$otherFish,'claims'=>(int)$claims,'tokenRetained'=>isset($_SESSION['action_tokens'][$token])], JSON_THROW_ON_ERROR);
