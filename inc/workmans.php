<?php
require_once __DIR__ . '/lib/flash.php';
require_once __DIR__ . '/tick/marfa.php';
if (!isset($db) || !$db instanceof mysqli) throw new RuntimeException('Нет подключения для работы Марфы');
$marfaEffects = array_intersect_key(get_defined_vars(), array_flip([
    'sc_act', 'vtr_act', 'drakon_act', 'fooder_act', 'school_act', 'vet_act',
    'vet_ps_r', 'lib_act', 'shmel_act', 'dexp', 'conveyor_act', 'vet_ps_m',
]));
$marfaCollective = null;
$marfaMember = null;
if (isset($mc)) $marfaCollective =& $mc;
if (isset($mcu)) $marfaMember =& $mcu;
$marfaNotices = tick_marfa($ku, (int)$time, $marfaEffects, $marfaCollective, $marfaMember, $db);
foreach ($marfaNotices as $marfaKey => $marfaNotice) flash_add($_SESSION, $marfaKey, $marfaNotice);
unset($marfaEffects, $marfaNotices, $marfaKey, $marfaNotice, $marfaCollective, $marfaMember);
