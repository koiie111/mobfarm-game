<?php
// Изолированная синтетическая загрузка и фиктивный SQL, без подключения к БД.
error_reporting(0);
$directory = sys_get_temp_dir() . '/collective-add-' . bin2hex(random_bytes(8));
mkdir($directory . '/images/soils', 0700, true);
file_put_contents($directory . '/upload.png', 'synthetic');
chdir($directory);
$_GET=['admin'=>'collectives','add'=>''];
$_POST=['ok'=>'1','name'=>'test','cena'=>'10','level'=>'1','rating'=>'1','time'=>'1'];
$_FILES=['inc'=>['type'=>'image/png','tmp_name'=>$directory.'/upload.png']];
$admin='collectives'; $admin_name='Колхозы';
final class AddProbe { public static int $writes=0; public static int $uploads=0; public static bool $userTable=false; }
function require_admin(): void {}
function db_querll($sql, array $params=[]): bool { AddProbe::$writes++; AddProbe::$userTable=str_contains($sql,'kolhoz_user'); return false; }
function db_insert_id(): int { return 0; }
function safe_move_uploaded_file($source, $target): bool { AddProbe::$uploads++; return copy($source, $target); }
function csrf_field(): string { return ''; }
function strlen2($s): int { return mb_strlen((string)$s); }
function err_game($s): void {}
http_response_code(200);
ob_start();
register_shutdown_function(static function () use ($directory): void {
    $body=ob_get_clean();
    $result=['status'=>http_response_code(),'sql_writes'=>AddProbe::$writes,'uploads'=>AddProbe::$uploads,
        'user_table'=>AddProbe::$userTable,'target_exists'=>is_file($directory . '/images/soils/0.png'),
        'body'=>str_contains($body,'недоступ')];
    if (is_file($directory . '/images/soils/0.png')) unlink($directory . '/images/soils/0.png');
    unlink($directory . '/upload.png');
    rmdir($directory . '/images/soils'); rmdir($directory . '/images'); rmdir($directory);
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
});
include __DIR__ . '/../../../inc/admin.collectives.php';
