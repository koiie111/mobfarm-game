<?php
require __DIR__.'/../test_db_guard.php';
require __DIR__.'/../../../inc/config.php';
require __DIR__.'/../../../inc/db.php';
function db_querll($sql,array $params=[]) { return db_query($sql,$params); }
require __DIR__.'/../../../inc/lib/login_throttle.php';
app_config_activate($argv[1]);
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
db_query('CREATE TEMPORARY TABLE kolhoz_login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(64), nick VARCHAR(64), time INT) ENGINE=InnoDB');
login_throttle_fail('farmer','192.0.2.1',1000);
$first=login_throttle_blocked('farmer','192.0.2.2',1001);
login_throttle_fail('farmer','192.0.2.1',1002);
$second=login_throttle_blocked('farmer','192.0.2.2',1003);
$expired=login_throttle_blocked('farmer','192.0.2.2',1013);
echo json_encode([$first,$second,$expired],JSON_THROW_ON_ERROR);
