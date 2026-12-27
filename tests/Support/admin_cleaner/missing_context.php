<?php
$authorised=false;
function require_admin(): void {global $authorised; $authorised=true;}
include __DIR__.'/../../../inc/admin.cleaner.php';
echo json_encode(['checked'=>$authorised,'status'=>http_response_code()]);
