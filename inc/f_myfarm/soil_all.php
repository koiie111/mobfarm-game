<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['soil_all'], $time)) return;
require_once dirname(__DIR__).'/lib/beds.php';
require_once dirname(__DIR__).'/lib/bed_soil.php';
bed_soil_page(bed_config('ground_f'), $ku, $time, bed_effects(get_defined_vars()), true);
