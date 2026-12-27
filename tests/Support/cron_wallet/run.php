<?php
$root=dirname(__DIR__, 3);
$GLOBALS['cron_source_root']=$root;
$GLOBALS['cron_stale']=($argv[1] ?? '') === 'stale';
$GLOBALS['cron_mode']=$argv[1] ?? '';
$GLOBALS['cron_script']=$argv[2] ?? 'g1';
$tmp=sys_get_temp_dir().'/cron-wallet-'.bin2hex(random_bytes(8));
mkdir($tmp.'/_cron', 0777, true); mkdir($tmp.'/inc'); mkdir($tmp.'/inc/lib');
copy($root.'/inc/lib/manual_harvest.php', $tmp.'/inc/lib/manual_harvest.php');
copy($root.'/inc/lib/tech.php', $tmp.'/inc/lib/tech.php');
foreach (['plant_availability.php','worker_experience.php','sale_decimal.php'] as $file) copy($root.'/inc/lib/'.$file, $tmp.'/inc/lib/'.$file);
$experience=file_get_contents($root.'/inc/lib/experience.php');
file_put_contents($tmp.'/inc/lib/experience.php', str_replace("require_once __DIR__ . '/wallet.php';", '', $experience));
copy($root . '/inc/lib/collective_gos.php', $tmp . '/inc/lib/collective_gos.php');
foreach (['guard.php', 'tehnika.php', $GLOBALS['cron_script'].'.php'] as $file) copy($root.'/_cron/'.$file, $tmp.'/_cron/'.$file);
copy($root.'/inc/tehnika.php', $tmp.'/inc/tehnika.php');
foreach (['start_sess.php', 'functions.php'] as $file) copy(__DIR__.'/inc/'.$file, $tmp.'/inc/'.$file);
file_put_contents($tmp.'/inc/bootstrap.php', <<<'PHP'
<?php
function bootstrap_cli() { global $gos, $mc; require __DIR__.'/start_sess.php'; require __DIR__.'/functions.php'; }
PHP);
register_shutdown_function(function () use ($tmp) {
    foreach (glob($tmp.'/_cron/*') as $file) unlink($file);
    foreach (['plant_availability.php','worker_experience.php','sale_decimal.php','experience.php'] as $file) unlink($tmp.'/inc/lib/'.$file); unlink($tmp.'/inc/lib/manual_harvest.php'); unlink($tmp.'/inc/lib/tech.php'); unlink($tmp.'/inc/lib/collective_gos.php'); rmdir($tmp.'/inc/lib');
    foreach (glob($tmp.'/inc/*') as $file) unlink($file);
    rmdir($tmp.'/_cron'); rmdir($tmp.'/inc'); rmdir($tmp);
});
chdir($tmp.'/_cron'); try { include $GLOBALS['cron_script'].'.php'; } catch (RuntimeException $e) {}
