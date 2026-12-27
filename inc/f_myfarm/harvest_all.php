<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['harvest_all'], $time)) return;
require_once dirname(__DIR__).'/lib/beds.php';
require_once dirname(__DIR__).'/lib/bed_harvest.php';
bed_harvest(bed_config('ground_f'), $ku, $time, bed_effects(get_defined_vars()), is_array($gos ?? null) ? $gos : [], is_array($mc ?? null) ? $mc : null, true);
