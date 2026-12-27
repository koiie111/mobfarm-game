<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['cultivator2'], $time)) return;
require_once __DIR__ . '/lib/beds.php';
require_once __DIR__ . '/lib/bed_cultivator.php';
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/cellar_initialization.php';
bed_cultivator(bed_config('polka2'), $ku, $time, bed_effects(get_defined_vars()), (int)($_GET['cultivator2'] ?? 0), false);
