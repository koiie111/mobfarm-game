<?php 
// Запуск только из CLI или с секретным ключом ?k=
if(php_sapi_name()!=='cli'){
include_once dirname(__FILE__).'/cron_key.php';
if(!defined('CRON_KEY') || !isset($_GET['k']) || !is_string($_GET['k']) || $_GET['k']!==constant('CRON_KEY')){header('HTTP/1.0 403 Forbidden');exit;}
}
