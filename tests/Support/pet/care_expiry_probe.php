<?php
declare(strict_types=1);
require __DIR__.'/../../../inc/lib/action_token.php';
ini_set('session.save_handler','files');
session_id('petcare'.bin2hex(random_bytes(10)));
session_start();
$out=[];
foreach (['pet_corm','pet_water'] as $scope) {
    $token=action_token_issue(3,$scope);
    $expires=$_SESSION['action_tokens'][$token]['expires'];
    $_SESSION['action_tokens'][$token]['expires']=time()-1;
    http_response_code(200);
    $out[]=[$expires-time()<=600,$expires-time()>590,action_token_consume(3,$scope,$token),http_response_code()];
}
session_destroy();echo json_encode($out,JSON_THROW_ON_ERROR);
