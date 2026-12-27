<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['change_plant2'])) return;
require_once __DIR__.'/lib/beds.php';
require_once __DIR__.'/lib/bed_plant_choice.php';
bed_plant_choice(bed_config('polka2'), $ku, $set ?? []);
