<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['water_all'], $time)) return;
require_once __DIR__ . '/lib/beds.php';
require_once __DIR__ . '/lib/bed_water.php';
require_once __DIR__ . '/lib/action_token.php';

bed_water(bed_config('ground'), $ku, $time, bed_effects(get_defined_vars()), null, true);
