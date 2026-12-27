<?php
// При сборке архива с мастером этот файл помещается в public/install.php.
declare(strict_types=1);

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$root = dirname(__DIR__);
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    http_response_code(403);
    exit('Для установки откройте эту страницу по HTTPS. Если HTTPS уже включён, проверьте настройки PHP у хостера.');
}
if (!is_file($root.'/installer/setup.php') || is_file($root.'/inc/config.local.php') || is_file($root.'/installer/installed')) {
    http_response_code(404);
    exit('Мастер недоступен.');
}
if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80600) {
    http_response_code(503);
    exit('Для установки выберите в панели PHP 8.3, 8.4 или 8.5.');
}
require_once $root.'/installer/setup.php';
require_once $root.'/installer/upgrade.php';
$upgrade = isset($_GET['upgrade']);
$action = $upgrade ? 'Обновление' : 'Установка';
require_once $root.'/inc/lib/csrf.php';
require_once $root.'/inc/lib/auth.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('MobfarmSetup');
session_start(['cookie_secure'=>true, 'cookie_httponly'=>true, 'cookie_samesite'=>'Strict']);
$issues = setup_preflight();
if (!$issues) $_SESSION['ownership'] ??= bin2hex(random_bytes(24));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    // Старые миграции печатают служебный отчёт. В браузер передаём только итог этапа.
    ob_start();
    try {
        setup_require(!$issues, 'Условия установки изменились. Обновите страницу.');
        $response = setup_step($upgrade);
        if ($response['done'] === $response['total']) {
            $_SESSION = [];
            session_destroy();
        }
    } catch (SetupProblem $error) {
        http_response_code(422);
        $response = ['error'=>$error->getMessage()];
    } catch (Throwable) {
        http_response_code(500);
        $response = ['error'=>'Установка остановлена. Проверьте права на таблицы и файлы, доступное место и версию MySQL. Существующую базу не очищайте.'];
    }
    ob_end_clean();
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $action ?> · Удивительный Колхоз</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f5ec;color:#18392e;font:16px/1.5 system-ui,sans-serif}
main{max-width:680px;margin:32px auto;padding:0 16px 40px}h1{font-size:clamp(24px,6vw,34px);line-height:1.15;margin:8px 0}
h2{font-size:19px;margin:0 0 10px}p{margin:8px 0 14px}small{color:#496354}section{border:1px solid #d6e0d1;background:white;border-radius:16px;padding:20px;margin-top:16px}
input,button,.go{font:inherit;border:1px solid #93ab9c;border-radius:8px;padding:10px 12px;width:100%;margin-top:5px;color:inherit}
input[type=checkbox]{width:auto;margin-right:5px}input:focus,button:focus{outline:3px solid #dfaa43}label{display:block;margin:10px 0 0;font-weight:600}input{font-weight:400}
button,.go{background:#16643e;color:white;font-weight:650;cursor:pointer;text-align:center;padding:13px;border:0;display:block;text-decoration:none}
button:disabled{opacity:.6;cursor:progress}code{overflow-wrap:anywhere;font-size:15px}#key{background:#eef4eb;padding:10px;display:block;border-radius:8px;user-select:all}
[hidden]{display:none}progress{width:100%;accent-color:#16643e}.error{color:#992e17}#message{font-weight:600}img{border-radius:8px;max-width:100%}
</style>
<script src="install.js" defer></script>
</head>
<body><main>
<img width="236" src="images/logo6.jpg" alt="">
<h1><?= $action ?> игры</h1>
<p>«Удивительный Колхоз»</p>
<?php if ($issues): ?>
<section><h2>Подготовьте хостинг</h2><ul>
<?php foreach ($issues as $issue): ?><li><?= htmlspecialchars($issue, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?>
</ul><p>Затем обновите эту страницу.</p></section>
<?php else: ?>
<p><a href="<?= $upgrade ? 'install.php' : '?upgrade' ?>"><?= $upgrade ? 'Создать новую игру' : 'Обновить старую игру с сохранением игроков' ?></a></p>
<noscript>Для пошаговой установки включите JavaScript.</noscript>
<form id="wizard" method="post" autocomplete="off">
<?= csrf_field() ?>
<section><h2>1. Подтвердите доступ к сайту</h2>
<p>В файловом менеджере хостинга откройте папку <b>installer</b> рядом с <b>public</b>. Создайте файл <b>key.txt</b> и сохраните в нём только этот код.</p>
<code id="key"><?= htmlspecialchars($_SESSION['ownership'], ENT_QUOTES, 'UTF-8') ?></code>
<p><small>Код действует для этого браузера. Не передавайте его другим людям.</small></p>
<label>Адрес игры<input name="url" type="url" required maxlength="512"></label>
</section>
<?php if ($upgrade): ?>
<section><h2>2. Подготовьте старую игру</h2>
<p>Мастер скопирует таблицы в отдельную базу на том же MySQL 8. Старая база останется на месте. Не открывайте сайт для игроков до проверки.</p>
<label>Имя старой базы<input name="source" required maxlength="64"></label>
<label><input type="checkbox" name="stopped" value="yes" required> Доступ к старому сайту закрыт, запросы завершены, фоновые задания остановлены.</label>
<label><input type="checkbox" name="backup" value="yes" required> После остановки я сохранил и проверил восстановление базы и файлов.</label>
<label><input type="checkbox" name="uploads" value="yes" required> Загрузки игроков перенесены в новый каталог и проверены.</label>
<details><summary>Карта кодировок для старых таблиц</summary>
<p>Оставьте поле пустым, если мастер не запросил карту. Для cp1251 и latin1 укажите проверенные решения по столбцам.</p>
<label>Карта JSON<input name="encoding" placeholder='{"таблица.поле":"standard"}'></label></details>
</section>
<section><h2>3. Подключите новую пустую базу</h2>
<p>Пользователю новой базы дайте временное право SELECT на все таблицы старой базы. На новой базе нужны все права.</p>
<?php else: ?>
<section><h2>2. Подключите пустую базу MySQL 8</h2>
<p>Создайте отдельную базу в панели хостинга и дайте пользователю права на неё. База старого сайта с игроками не подходит.</p>
<?php endif; ?>
<label>Сервер MySQL<input name="host" required value="localhost" maxlength="255"></label>
<label>Имя новой базы<input name="database" required maxlength="64"></label>
<label>Пользователь базы<input name="username" required maxlength="64"></label>
<label>Пароль базы<input name="secret" type="password" required autocomplete="off" maxlength="512"></label>
</section>
<?php if ($upgrade): ?>
<p>Сохраняются существующие аккаунты, пароли и права. Оставьте вкладку открытой до завершения.</p>
<button id="start" type="submit" disabled>Скопировать и обновить игру</button>
<?php else: ?>
<section><h2>3. Создайте администратора</h2>
<label>Ник в игре<input name="nick" required minlength="4" maxlength="16"></label>
<label>Электронная почта<input type="email" name="email" maxlength="50" required></label>
<label>Пароль от игры<input type="password" name="password" minlength="12" maxlength="32" autocomplete="new-password" required></label>
<small>От 12 до 32 символов. Придумайте отдельный пароль для игры.</small>
<label>Повторите пароль<input type="password" name="repeat" minlength="12" maxlength="32" autocomplete="new-password" required></label>
</section>
<p>Мастер создаст таблицы, загрузит справочники и применит обновления. Оставьте вкладку открытой до завершения.</p>
<button id="start" type="submit" disabled>Установить игру</button>
<?php endif; ?>
</form>
<progress id="progress" hidden></progress><p role="status" id="message"></p>
<section id="success" hidden><h2><?= $upgrade ? 'Копия игры обновлена' : 'Игра установлена' ?></h2>
<?php if ($upgrade): ?>
<p>Уберите доступ нового пользователя MySQL к старой базе. До переключения проверьте старый аккаунт, баланс, склад и изображения. Для отката до открытия верните прежнюю папку сайта и задания.</p>
<?php endif; ?>
<p>Мастер заблокирован. Удалите папку <b>installer</b>, файлы <b>public/install.php</b> и <b>public/install.js</b>. Снимите временное право записи PHP в <b>inc</b>.</p>
<p>Войдите под своим ником. Проверьте почту и настройте резервное копирование в панели хостинга.</p>
<a class="go" href="./?auth">Войти в игру</a></section>
<?php endif; ?>
</main></body></html>
