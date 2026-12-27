<?php
require_once __DIR__ . '/lib/flash.php';
require_once __DIR__ . '/tick/trofim.php';
$trofimEffects = array_intersect_key(get_defined_vars(), array_flip([
    'hp_act','hp_ps','mc_hp_act','mc_hp_ps','sc_act','vtr_act','irregate_act',
    'irregate_act_mnp','irregate_act_m','drakon_act','school_act','lib_act','shmel_act',
    'dexp','sponder_act','seeder_act','seeder_act_skid','soiler_act',
    'harvester_act','catchfish_act','yastreb_act','greenhouse_act','greenhouse_ps',
]));
$trofimCollective = null; $trofimMember = null;
if (isset($mc)) $trofimCollective =& $mc;
if (isset($mcu)) $trofimMember =& $mcu;
$trofimNotices = tick_trofim($ku, (int)$time, $trofimEffects, ($gos ?? null) ?: [], $trofimCollective, $trofimMember);
foreach ($trofimNotices as $trofimKey => $trofimNotice) flash_add($_SESSION, $trofimKey, $trofimNotice);
unset($trofimEffects, $trofimCollective, $trofimMember, $trofimNotices, $trofimKey, $trofimNotice);
