<?php
require_once __DIR__.'/lib/tech.php';
if (!isset($ku, $time) || !is_array($ku)) { http_response_code(403); return; }
// Старые обработчики читают флаги из текущей области видимости.
extract(tech_bonuses($ku, is_array($mc ?? null) ? $mc : null, $time, isset($fb) ? ['fb' => $fb] : []));
