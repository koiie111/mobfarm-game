<?php
if (!isset($ku) || !is_array($ku) || (int)($ku['id'] ?? 0) < 1) { http_response_code(403); return; }
if (!isset($_GET['clean_grounds'], $time)) return;
require_once dirname(__DIR__).'/lib/beds.php';
require_once dirname(__DIR__).'/lib/bed_clean.php';
bed_clean(bed_config('ground_f'), $ku, $time);
