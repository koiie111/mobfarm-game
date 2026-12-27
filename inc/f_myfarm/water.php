<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['water'], $time)) return;
require_once dirname(__DIR__).'/lib/beds.php';
require_once dirname(__DIR__).'/lib/bed_water.php';
require_once dirname(__DIR__).'/lib/action_token.php';
require_once dirname(__DIR__).'/lib/pond_initialization.php';
bed_water(bed_config('ground_f'), $ku, $time, bed_effects(get_defined_vars()), (int)($_GET['water'] ?? 0), false);
