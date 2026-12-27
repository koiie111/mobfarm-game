<?php
include_once __DIR__ . '/guard.php';
// Каждый садовник получает собственные значения техники.
unset(
$dexp,
    $conveyor_act, $conveyor_act2, $conveyor_act3, $cr,
    $cultivator_act, $cultivator_f_act, $cultivator_sh_act, $drakon_act,
    $exp, $fb, $flowerbed_act, $fooder_act,
    $fooder_act2, $fooder_act3, $fr, $greenhouse_act,
    $greenhouse_ps, $harvester2_act, $harvester_act, $harvester_f_act,
    $harvester_sh_act, $hp_act, $hp_ps, $hv,
    $ig, $irregate_act, $irregate_act_m, $irregate_act_mnp,
    $irregate_f_act, $irregate_f_act_m, $irregate_f_act_mnp, $irregate_sh_act,
    $irregate_sh_act_m, $irregate_sh_act_mnp, $lib_act, $mc_hp_act,
    $mc_hp_ps, $mc_p_soiler, $payment_act, $payment_ps,
    $sc_act, $school_act, $sd, $seeder2_act,
    $seeder2_act_skid, $seeder_act, $seeder_act_skid, $seeder_f_act,
    $seeder_f_act_skid, $seeder_sh_act, $seeder_sh_act_skid, $shmel_act,
    $soiler_act, $soiler_f_act, $soiler_s_act, $soiler_sh_act,
    $sr, $vet_act, $vet_ps_m, $vet_ps_r,
    $vtr_act, $yastreb_act
);
include __DIR__ . '/../inc/tehnika.php';

// Календарь относится к текущему игроку, а не к предыдущей итерации.
if (($ku['expdouble'] ?? '') === date('D')) $dexp=1;
