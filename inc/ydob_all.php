<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/manual_food_request.php';
require_once 'inc/lib/manual_tree_food.php';
if (isset($_GET['ydob_all'])) {
    csrf_check();
    $foodUserId=(int)$ku['id']; $effects=get_defined_vars();
    $result=manual_food_request($foodUserId,'tree_food_all',$_GET['once'] ?? null,
        static function () use ($foodUserId,$time,$effects): array {
            $fed=false;
            [$earned,$short]=manual_tree_food($foodUserId,null,null,$time,$effects,$fed);
            return [$earned,$short,$fed];
        });
    if ($result===false) return;
    [$earned,$short]=$result;
    if ($earned>0 || !$short) $_SESSION['rating']=$earned;
    if ($short) $_SESSION['err']=1;
    header('Location:?mytreefarm&'.passgen());
    exit;
}
