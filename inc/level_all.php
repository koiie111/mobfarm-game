<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__.'/lib/animal_upgrade.php';
require_once __DIR__.'/lib/action_token.php';
if (isset($_GET['level_all'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null;
    [$animalUpgraded,$animalUpgradeShort]=animal_upgrade_all($uid,'pet',(int)$_GET['level_all'],
        static fn(): bool => action_token_consume_tx($uid,'pet_upgrade_all',$once));
    if (http_response_code()===409) return;
    if (!$animalUpgraded && $animalUpgradeShort!=='0') $_SESSION['no_money']=$animalUpgradeShort;
    header("Location:?mypetfarm&moderate&".passgen());
    exit;
}
