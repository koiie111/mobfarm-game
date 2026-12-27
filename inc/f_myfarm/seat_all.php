<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['seat_all'], $time)) return;
require_once dirname(__DIR__).'/lib/beds.php';
require_once dirname(__DIR__).'/lib/bed_seat.php';
bed_seat(bed_config('ground_f'), $ku, $time, $set ?? [], bed_effects(get_defined_vars()), is_array($gos ?? null) ? $gos : null, isset($mc), true);
