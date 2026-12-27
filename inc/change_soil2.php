<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['change_soil2'])) return;
require_once __DIR__.'/lib/beds.php';
require_once __DIR__.'/lib/bed_soil_choice.php';
bed_change_soil(bed_config('polka2'), $ku);
