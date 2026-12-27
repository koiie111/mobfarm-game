<?php

// Наборы сохраняют исторический приоритет страниц; выполняется первый подходящий маршрут.
// Пути заданы только этими константами, include получает контекст index.php.
const ROUTE_RENDERED = '@rendered';
const ROUTE_NOT_FOUND = ':route-404';
const ROUTE_NOOP = ':route-noop';
const ROUTE_LEGACY_ARENA = ':route-legacy-arena';


const ROUTES_EARLY = [
    'jurnal' => 'inc/jurnal/jurnal.php', 'admin_mod' => 'inc/admin_mod.php',
    'mail_al' => 'inc/mail_al.php', 'elysium' => 'inc/elysium/elysium.php',
];
const ROUTES_INDEPENDENT = [
    'storage' => 'inc/storage.php', 'myfarm' => 'inc/myfarm.php', 'iconupload' => ROUTE_NOT_FOUND,
];
const ROUTES_OBJECTS = [
    'collective' => 'inc/collective.php', 'gos' => 'inc/gos.php', 'gos_fallback' => 'inc/action.php',
    'comp' => 'inc/comp.php', 'comp_fallback' => 'inc/comp_page.php',
    'goshistory' => 'inc/goshistory.php', 'comphistory' => 'inc/comphistory.php',
    'jalob' => 'inc/jalob.php', 'mail' => 'inc/mail.php',
];
const ROUTES_LAST = ['obyv' => 'inc/obyv.php', 'default' => 'inc/myfarm.php'];
const ROUTES_ADMIN = [
    'pets' => 'inc/admin.pets.php',
    'plants' => 'inc/admin.plants.php',
    'fish' => 'inc/admin.fish.php',
    'trees' => 'inc/admin.trees.php',
    'recipes' => 'inc/admin.recipes.php',
    'soils' => 'inc/admin.soils.php',
    'users' => 'inc/admin.users.php',
    'collectives' => 'inc/admin.collectives.php',
    'levels' => 'inc/admin.levels.php',
    'gifts' => 'inc/admin.gifts.php',
    'obyv' => 'inc/admin.obyv.php',
    'gos' => 'inc/admin.gos.php',
    'podarok' => 'inc/admin.podarok.php',
    'iconupload' => 'inc/admin.iconupload.php',
    'spam' => 'inc/admin.spam.php',
    'spam_log' => 'inc/admin.spam_log.php',
    'cleaner' => 'inc/admin.cleaner.php',
];

const ROUTES_SHOP_VALUES = [
    'hydropinics','vetriak','scarecrow','talisman','dog','iconka','flowerbed',
    'workman','trofim','gardener','inkubator','fooder2','conveyor2','sponder','incubator',
    'catchfish','cultivator','cultivator2','seeder','seeder2','harvester','harvester2',
    'irregate','soiler','conveyor','fooder','sh_cultivator','sh_seeder','sh_harvester',
    'sh_irregate','sh_soiler','f_cultivator','f_seeder','f_harvester','f_irregate','f_soiler','helicopter',
];



const ROUTES_FIRST = [
    ['myhouse', 'inc/myhouse.php', null], ['technics', 'inc/technics.php', null],
    ['zags', 'zags/index.php', null], ['firms', ROUTE_NOT_FOUND, null],
    ['ArenaLinkHistory', 'inc/arena/history.php', 25], ['ArenaLinkBoy', 'inc/arena/boy_user.php', 25],
    ['arena', 'inc/arena/index.php', 25], ['add_boy', 'inc/arena/add_boy.php', 25],
    ['go_boy', 'inc/arena/go_boy.php', 25], ['battle', 'inc/arena/battle.php', 25],
    ['bbp', 'inc/arena/buy_plant.php', 25],
    ['ohota_index', 'inc/oxota/index.php', null], ['ohota_lock', 'inc/oxota/lock.php', null],
    ['ohota_pokypka', 'inc/oxota/pokypka.php', null], ['ohota_ok', 'inc/oxota/ok.php', null],
    ['ohota_prod_zver', 'inc/oxota/prod_zver.php', null], ['ohota_xran', 'inc/oxota/xran.php', null],
    ['ohota_top', 'inc/oxota/top.php', null], ['quest', 'inc/quest.php', null],
];
const ROUTES_SECOND = [
    ['kletka', 'inc/storage3.php', null], ['ArenaLinkBoy', ROUTE_LEGACY_ARENA, null],
    ['arena', 'inc/arena.php', null], ['add_boy', ROUTE_LEGACY_ARENA, null],
    ['go_boy', ROUTE_LEGACY_ARENA, null], ['battle', ROUTE_LEGACY_ARENA, null],
    ['mymine', 'inc/mine/mymine.php', null],
];

const ROUTES_TICKETS = [
    ['tikets', 'inc/tikets.php', null], ['ruletka', 'inc/ruletka.php', null],
];
const ROUTES_PET = [
    ['Pet', 'inc/Pet/index.php', null], ['house', 'inc/house.php', null],
];
const ROUTES_MAIN_PREFIX = [
    ['rubpad', 'inc/rubpad.php', null],
    ['processing', 'inc/processing.php', null, 'paseka'],
    ['paseka', 'inc/paseka.php', null], ['ruletkam', 'inc/ruletkam.php', null],
    ['stock', 'inc/stock.php', null], ['vin', 'inc/vin.php', null],
    ['test', 'inc/test.php', null], ['ruletka', 'inc/ruletka.php', null],
    ['rib', 'inc/rib.php', null], ['vin_info', 'inc/vin_info.php', null],
    ['razvod', 'zags/razvod.php', null], ['kustatus', ROUTE_NOT_FOUND, null],
    ['myfarm', 'inc/myfarm.php', null], ['kot', 'inc/kot.php', null],
    ['f_myfarm', 'inc/f_myfarm.php', null], ['adminprivet', ROUTE_NOT_FOUND, null, null, true],
    ['licen', 'inc/licen.php', null], ['admins', 'inc/admin_listmes.php', null],
];

const ROUTES_MAIN_NEXT = [
    ['action', 'zags/zags.php', null], ['act=svad', ROUTE_NOT_FOUND, null], ['npet', ROUTE_NOT_FOUND, null],
    ['warehouse', 'inc/warehouse.php', null], ['f_warehouse', 'inc/f_warehouse.php', null],
    ['mypetfarm', 'inc/petfarm.php', null], ['skr', ROUTE_NOT_FOUND, null],
    ['skr_pogreb', ROUTE_NOT_FOUND, null], ['skr_sad', ROUTE_NOT_FOUND, null],
    ['skr_prud', ROUTE_NOT_FOUND, null], ['skr_zver', ROUTE_NOT_FOUND, null],
    ['center', 'inc/center.php', null], ['web', 'inc/payment/web.php', null],
    ['mysetting', 'inc/setting.php', null], ['AvatarUpload', 'inc/AvatarUpload.php', null],
    ['catchfish', 'inc/catchfish.php', null], ['parol', ROUTE_NOT_FOUND, null],
    ['auto', 'inc/auto.php', null], ['parol', ROUTE_NOT_FOUND, null],
];
const ROUTES_MAIN_MIDDLE = [
    ['converter', 'inc/converter.php', null],
    ['buy_plant', 'inc/buy_plant.php', null], ['payment', 'inc/payment.php', null],
    ['pok2', 'inc/pokypka2.php', null], ['actions', 'inc/actions.php', null],
];
const ROUTES_MAIN_PUBLIC = [
    ['rating', 'inc/rating.php', null, 'collective'], ['online', 'inc/online.php', null],
];

const ROUTES_MAIN_AFTER_PROFILE = [
    ['lottery', 'inc/lottery.php', 1], ['p_mail', 'inc/p_mail.php', null], ['mail', 'inc/mail.php', null],
];
const ROUTES_MAIN_SOCIAL = [
    ['forum', 'inc/forum.php', null], ['podarok', 'inc/podarok.php', null],
    ['chat', 'inc/chat.php', null], ['out', 'inc/out.php', null],
    ['search', 'inc/search.php', null], ['search_collective', 'inc/search_ct.php', null],
    ['collectives', 'inc/collectives.php', null], ['mycollective', 'inc/mycollective.php', null],
    ['collective_create', 'inc/collective_create.php', null],
];
const ROUTES_MAIN_TAIL = [
    ['change_nickname', 'inc/change_nick.php', null], ['anketa', 'inc/anketa.php', null],
    ['mycellar', 'inc/mycellar.php', null], ['mytreefarm', 'inc/treefarm.php', null],
    ['settings', 'inc/settings.php', null], ['smiles', 'inc/smiles.php', null],
    ['friends', 'inc/friends.php', null], ['blacklist', 'inc/blacklist.php', null],
    ['support', 'inc/support.php', null], ['rules', 'inc/rules.php', null],
];

const ROUTES_SECONDARY_PREFIX = [
    ['myfarm', 'inc/myfarm.php', null], ['warehouse', 'inc/warehouse.php', null],
    ['mypetfarm', 'inc/petfarm.php', null], ['center', 'inc/center.php', null],
    ['kassa', ROUTE_NOT_FOUND, null], ['converter', 'inc/converter.php', null],
    ['buy_plant', 'inc/buy_plant.php', null], ['buy_plant2', 'inc/buy_plant2.php', null],
    ['market', 'inc/market.php', null], ['payment', 'inc/payment.php', null],
    ['rating', 'inc/rating.php', null, 'collective'], ['online', 'inc/online.php', null],
];
const ROUTES_SECONDARY_SOCIAL = [
    ['forum', 'inc/forum.php', null], ['chat', 'inc/chat.php', null],
    ['search', 'inc/search.php', null], ['search_collective', 'inc/search_ct.php', null],
    ['collectives', 'inc/collectives.php', null], ['mycollective', 'inc/mycollective.php', null],
    ['collective_create', 'inc/collective_create.php', null],
];
const ROUTES_SECONDARY_TAIL = [
    ['mailr', 'inc/mailr.php', null], ['change_nick', 'inc/change_nick.php', null],
    ['comphistory', 'inc/comphistory.php', null],
];

// Guard загружает поля профиля одним запросом; диспетчер передаёт их модулю.
const ROUTES_PROFILE_PRIMARY = [
    ['user', null, 'inc/user.php'], ['uf', null, 'inc/uf.php'], ['upf', 10, 'inc/upf.php'],
    ['uo', null, 'inc/uo.php'], ['uc', 1, 'inc/uc.php'], ['uw', 15, 'inc/uw.php'],
    ['ug', 20, 'inc/ug.php'],
];

const ROUTES_TARGET_PRIMARY = [
    ['presents', null, 'inc/presents.php'], ['communication', null, 'inc/communication.php'],
    ['dostig', null, 'inc/dostig.php'],
];
const ROUTES_PROFILE_SECONDARY = [
    ['user', null, 'inc/user.php'], ['uf', null, 'inc/uf.php'],
    ['upf', 10, 'inc/upf.php'], ['uc', 10, 'inc/uc.php'],
];

const ROUTES_TARGET_SECONDARY = [
    ['presents', 'inc/presents.php', false, null],
    ['perevod', 'inc/perevod.php', true, null], ['perevod2', 'inc/perevod2.php', true, 100],
    ['perevod3', 'inc/perevod3.php', true, 105], ['perevod4', 'inc/perevod4.php', true, 120],
    ['communication', 'inc/communication.php', false, null], ['dostig', 'inc/dostig.php', false, null],
];



const ROUTES_HELP_PRIMARY = [
    'plants' => 'inc/hp.php', 'animals' => 'inc/ha.php', 'works' => 'inc/hw.php',
    'fishs' => 'inc/fishs.php', 'trees' => 'inc/tr.php', 'soils' => 'inc/hs.php',
];
const ROUTES_HELP_SECONDARY = [
    'plants' => 'inc/hp.php', 'recipes' => 'inc/hr.php', 'animals' => 'inc/ha.php', 'soils' => 'inc/hs.php',
];



require_once __DIR__ . '/lib/routing.php';
