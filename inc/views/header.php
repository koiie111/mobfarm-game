<?php
if (!isset($title)) return;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Лучшая онлайн игра. Заходи почувствуй себя настоящим фермером.">
<meta name=keywords content="колхоз,онлайн,игра,онлайн игра,удивительный колхоз,myfarmgroup,ферма,моя ферма,онлайн ферма,myfarm mobi,myfarmer,mkolhoz">
<title>
<?= hsc($title) ?>
</title>
<link rel="shortcut icon" href="<?= dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php') === '/' ? '/' : '' ?>favicon.ico" />
<?php
echo '<link rel="stylesheet" href="main.css?v='.substr(hash_file('sha256', dirname(__DIR__, 2).'/public/main.css'), 0, 12).'" type="text/css" />';

?>

<style type="text/css"> .dashedtext 
{
 border-bottom: 1pxdashed red; 
}
 </style>
</head>
<body>
<div class="body">
