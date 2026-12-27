<?php
if (!isset($mc) || !is_array($mc) || empty($mc['id'])) return;
require_once __DIR__ . '/lib/collective_recalculate.php';
collective_recalculate((int)$mc['id'], (int)$time);
