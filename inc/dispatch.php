<?php
// Прямое подключение без подтверждённого игрока не выполняет маршруты.
if (!isset($ku) || !is_array($ku)) { http_response_code(401); return; }
// Первой выбирается страница; её собственные подвиды остаются в $_GET.
if (isset($_GET['jurnal'])) { include_once ROUTES_EARLY['jurnal']; goto route_done; }
if (isset($_GET['admin_mod'])) { include_once ROUTES_EARLY['admin_mod']; goto route_done; }
if (isset($_GET['mail_al'])) { include_once ROUTES_EARLY['mail_al']; goto route_done; }
if (isset($_GET['elysium'])) { include_once ROUTES_EARLY['elysium']; goto route_done; }
include_once 'inc/shop.php';
if (route_shop_page($_GET)) goto route_done;
if (route_first(ROUTES_FIRST, $_GET, $ku['level']) !== null) {
    if (route_first(ROUTES_FIRST, $_GET, $ku['level']) === ROUTE_NOT_FOUND) route_unavailable();
    elseif (route_first(ROUTES_FIRST, $_GET, $ku['level']) !== ROUTE_NOOP) include_once route_first(ROUTES_FIRST, $_GET, $ku['level']);
    goto route_done;
}
if (route_first(ROUTES_SECOND, $_GET, $ku['level']) !== null) {
    if (route_first(ROUTES_SECOND, $_GET, $ku['level']) === ROUTE_NOT_FOUND) route_unavailable();
    elseif (route_first(ROUTES_SECOND, $_GET, $ku['level']) !== ROUTE_NOOP) include_once route_first(ROUTES_SECOND, $_GET, $ku['level']);
    goto route_done;
}
if(isset($_GET['storage'])){include_once ROUTES_INDEPENDENT['storage']; goto route_done;}
if(isset($_GET['myfarm'])){include_once ROUTES_INDEPENDENT['myfarm']; goto route_done;}
if (route_first(ROUTES_TICKETS, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_TICKETS, $_GET, $ku['level']);
    goto route_done;
}
if (route_first(ROUTES_PET, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_PET, $_GET, $ku['level']);
    goto route_done;
}
if(isset($_GET['iconupload'])){route_unavailable(); goto route_done;}
if (route_first(ROUTES_MAIN_PREFIX, $_GET, $ku['level'], is_admin($ku)) !== null) {
    if (route_first(ROUTES_MAIN_PREFIX, $_GET, $ku['level'], is_admin($ku)) === ROUTE_NOT_FOUND) route_unavailable();
    elseif (route_first(ROUTES_MAIN_PREFIX, $_GET, $ku['level'], is_admin($ku)) !== ROUTE_NOOP) include_once route_first(ROUTES_MAIN_PREFIX, $_GET, $ku['level'], is_admin($ku));
    goto route_done;
}
elseif (route_first(ROUTES_MAIN_NEXT, $_GET, $ku['level']) !== null) {
    if (route_first(ROUTES_MAIN_NEXT, $_GET, $ku['level']) === ROUTE_NOT_FOUND) route_unavailable();
    elseif (route_first(ROUTES_MAIN_NEXT, $_GET, $ku['level']) !== ROUTE_NOOP) include_once route_first(ROUTES_MAIN_NEXT, $_GET, $ku['level']);
    goto route_done;
}
// mailing с collective — подвид Почтамта; отдельный ключ сохраняет прежний fallback.
elseif(isset($_GET['mailing']) && !isset($_GET['collective'])){goto route_done; /* Историческая пустая страница. */}
elseif (route_first(ROUTES_MAIN_MIDDLE, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_MAIN_MIDDLE, $_GET, $ku['level']);
    goto route_done;
}
elseif(isset($_GET['jalob']) && $ku['status']>0){include_once ROUTES_OBJECTS['jalob']; goto route_done;}
//============
elseif (route_first(ROUTES_MAIN_PUBLIC, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_MAIN_PUBLIC, $_GET, $ku['level']);
    goto route_done;
}

else {
    switch (route_profile_first(ROUTES_PROFILE_PRIMARY, $_GET, $ank)) {
    case 'user':
$au=$ank;
include_once ROUTES_PROFILE_PRIMARY[0][2];
        goto route_done;
    case 'uf':
$au=$ank;
include_once ROUTES_PROFILE_PRIMARY[1][2];
        goto route_done;
    case 'upf':
$au=$ank;
include_once ROUTES_PROFILE_PRIMARY[2][2];
        goto route_done;
    case 'uo':
$au=$ank;
include_once ROUTES_PROFILE_PRIMARY[3][2];
        goto route_done;
    case 'uc':
include_once ROUTES_PROFILE_PRIMARY[4][2];
        goto route_done;
    case 'uw':
$au=$ank;
include_once ROUTES_PROFILE_PRIMARY[5][2];
        goto route_done;
    case 'ug':
if (!$ank || (int)$ank['level'] < 20) {
    http_response_code(404);
    echo '<div class="content">Сад недоступен.</div>';
    include_once 'inc/foot.php';
    exit;
}
$au = $ank;
include_once ROUTES_PROFILE_PRIMARY[6][2];
        goto route_done;
    default:
if (isset($_GET['ug'])) {
    http_response_code(404);
    echo '<div class="content">Сад недоступен.</div>';
    include_once 'inc/foot.php';
    exit;
}
if (route_first(ROUTES_MAIN_AFTER_PROFILE, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_MAIN_AFTER_PROFILE, $_GET, $ku['level']);
    goto route_done;
}
else {
    switch (route_profile_first(ROUTES_TARGET_PRIMARY, $_GET, $ank)) {
    case 'presents':
include_once ROUTES_TARGET_PRIMARY[0][2];
        goto route_done;
    case 'communication':
$anku=$ank;
include_once ROUTES_TARGET_PRIMARY[1][2];
        goto route_done;
    case 'dostig':
$anku=$ank;
include_once ROUTES_TARGET_PRIMARY[2][2];
        goto route_done;
    default:
if (route_help(ROUTES_HELP_PRIMARY, $_GET) !== null) {
    include_once route_help(ROUTES_HELP_PRIMARY, $_GET);
    goto route_done;
}

elseif (route_first(ROUTES_MAIN_SOCIAL, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_MAIN_SOCIAL, $_GET, $ku['level']);
    goto route_done;
}
elseif(isset($_GET['collective']) && $ct=db_row("SELECT * FROM `kolhoz_collective` WHERE `id` = ?", [intval($_GET['collective'])])){
include_once ROUTES_OBJECTS['collective'];
goto route_done;
}
elseif(isset($_GET['goshistory'])){include_once ROUTES_OBJECTS['goshistory']; goto route_done;}
elseif(isset($_GET['gos']) && $goss=db_row("SELECT * FROM `kolhoz_collective_gos` WHERE `id` = ?", [intval($_GET['gos'])])){
include_once ROUTES_OBJECTS['gos'];
goto route_done;
}
elseif(isset($_GET['gos'])){include_once ROUTES_OBJECTS['gos_fallback']; goto route_done;}
elseif(isset($_GET['comphistory'])){include_once ROUTES_OBJECTS['comphistory']; goto route_done;}
elseif(isset($_GET['comp']) && $comp=db_row("SELECT * FROM `kolhoz_collective_comp` WHERE `id` = ?", [intval($_GET['comp'])])){
include_once ROUTES_OBJECTS['comp'];
goto route_done;
}
elseif(isset($_GET['comp'])){include_once ROUTES_OBJECTS['comp_fallback']; goto route_done;}
elseif (($pageModule = route_first(ROUTES_MAIN_TAIL, $_GET, $ku['level'])) !== null) {
    if ((include_once $pageModule) === ROUTE_RENDERED) return;
    goto route_done;
}
    }
}
    }
}
if (route_first(ROUTES_SECONDARY_PREFIX, $_GET, $ku['level']) !== null) {
    if (route_first(ROUTES_SECONDARY_PREFIX, $_GET, $ku['level']) === ROUTE_NOT_FOUND) route_unavailable();
    elseif (route_first(ROUTES_SECONDARY_PREFIX, $_GET, $ku['level']) !== ROUTE_NOOP) include_once route_first(ROUTES_SECONDARY_PREFIX, $_GET, $ku['level']);
    goto route_done;
}

else {
    switch (route_profile_first(ROUTES_PROFILE_SECONDARY, $_GET, $ank)) {
    case 'user':
$au=$ank;
include_once ROUTES_PROFILE_SECONDARY[0][2];
        goto route_done;
    case 'uf':
$au=$ank;
include_once ROUTES_PROFILE_SECONDARY[1][2];
        goto route_done;
    case 'upf':
$au=$ank;
include_once ROUTES_PROFILE_SECONDARY[2][2];
        goto route_done;
    case 'uc':
$ku=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$ku[id]'"));
include_once ROUTES_PROFILE_SECONDARY[3][2];
        goto route_done;
    default:
if(isset($_GET['mail'])){include_once ROUTES_OBJECTS['mail']; goto route_done;}
else {
    switch (route_target_first(ROUTES_TARGET_SECONDARY, $_GET, $ku, $ank)) {
    case 'presents':
include_once ROUTES_TARGET_SECONDARY[0][1];
        goto route_done;
    case 'perevod':
include_once ROUTES_TARGET_SECONDARY[1][1];
        goto route_done;
    case 'perevod2':
$anku=$ank;
include_once ROUTES_TARGET_SECONDARY[2][1];
        goto route_done;
    case 'perevod3':
$anku=$ank;
include_once ROUTES_TARGET_SECONDARY[3][1];
        goto route_done;
    case 'perevod4':
$anku=$ank;
include_once ROUTES_TARGET_SECONDARY[4][1];
        goto route_done;
    case 'communication':
$anku=$ank;
include_once ROUTES_TARGET_SECONDARY[5][1];
        goto route_done;
    case 'dostig':
$anku=$ank;
include_once ROUTES_TARGET_SECONDARY[6][1];
        goto route_done;
    default:
if (route_help(ROUTES_HELP_SECONDARY, $_GET) !== null) {
    include_once route_help(ROUTES_HELP_SECONDARY, $_GET);
    goto route_done;
}

elseif (route_first(ROUTES_SECONDARY_SOCIAL, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_SECONDARY_SOCIAL, $_GET, $ku['level']);
    goto route_done;
}
elseif(isset($_GET['collective']) && $ct=db_row("SELECT * FROM `kolhoz_collective` WHERE `id` = ?", [intval($_GET['collective'])])){
include_once ROUTES_OBJECTS['collective'];
goto route_done;
}
elseif (route_first(ROUTES_SECONDARY_TAIL, $_GET, $ku['level']) !== null) {
    include_once route_first(ROUTES_SECONDARY_TAIL, $_GET, $ku['level']);
    goto route_done;
}
    }
}
    }
}
if(isset($_GET['obyv'])){include_once ROUTES_LAST['obyv'];}
elseif(isset($_GET['admin'])){
require_admin();
if($_SERVER['REQUEST_METHOD']==='POST' || isset($_GET['teh_on']) || isset($_GET['teh_off']))check_same_origin();
$admin=hsc($_GET['admin']);
if($admin=='plants')$admin_name='Растения';
elseif($admin=='recipes')$admin_name='Рецепты';
elseif($admin=='pets')$admin_name='Животные';
elseif($admin=='fish')$admin_name='Рыбы';
elseif($admin=='soils')$admin_name='Удобрения';
elseif($admin=='levels')$admin_name='Уровни';
elseif($admin=='gifts')$admin_name='Подарки';
elseif($admin=='smiles')$admin_name='Смайлы';
elseif($admin=='users')$admin_name='Пользователи';
elseif($admin=='iconupload')$admin_name='Смена иконки';
elseif($admin=='spam')$admin_name='Анти-спам';
elseif($admin=='spam_log')$admin_name='Логи анти-спам';
elseif($admin=='cleaner')$admin_name='Очистка за призраком';
elseif($admin=='gos')$admin_name='Госзаказ';
elseif($admin=='users2')$admin_name='Алмазы(обнулить)';
elseif($admin=='collectives')$admin_name='Колхозы';
elseif($admin=='trees')$admin_name='Деревья';
elseif($admin=='obyv')$admin_name='Объявления';
elseif($admin=='podarok')$admin_name='Подарок';
else $admin_name='Админка';
if ($_GET['admin'] === 'setting') route_unavailable();
elseif (is_string($_GET['admin']) && isset(ROUTES_ADMIN[$_GET['admin']])) include_once ROUTES_ADMIN[$_GET['admin']];
else include_once 'inc/admin.list.php';
}
elseif (route_profile_requested($_GET)) route_unavailable();
else include_once ROUTES_LAST['default'];

return;

route_done:
// Одностраничный legacy URL сохраняет прежний fallback после вернувшегося обработчика.
// При конфликте страниц нельзя запускать действия второй страницы через myfarm.php.
if (route_single_page($_GET)) include_once ROUTES_LAST['default'];
