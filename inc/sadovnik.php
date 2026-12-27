<?php
require_once __DIR__ . '/lib/flash.php';
require_once __DIR__ . '/tick/gardener.php';
$gardenerEffects = array_intersect_key(get_defined_vars(), array_flip([
    'hp_act','hp_ps','mc_hp_act','mc_hp_ps','sc_act','vtr_act','irregate_act',
    'irregate_act_mnp','irregate_act_m','drakon_act','school_act','lib_act','shmel_act',
    'dexp','cultivator_act','seeder_act','seeder_act_skid','soiler_act',
    'harvester_act','catchfish_act','yastreb_act','greenhouse_act','greenhouse_ps',
]));
$gardenerCollective = null; $gardenerMember = null;
if (isset($mc)) $gardenerCollective =& $mc;
if (isset($mcu)) $gardenerMember =& $mcu;
$gardenerResult = tick_gardener($ku, (int)$time, $gardenerEffects, ($gos ?? null) ?: [], $gardenerCollective, $gardenerMember);
foreach ($gardenerResult['notices'] as $gardenerKey => $gardenerNotice) flash_add($_SESSION, $gardenerKey, $gardenerNotice);
foreach ($gardenerResult['messages'] as $gardenerMessage) echo $gardenerMessage;
unset($gardenerEffects, $gardenerCollective, $gardenerMember, $gardenerResult, $gardenerKey, $gardenerNotice, $gardenerMessage);
