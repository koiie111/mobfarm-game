<?php
require_once __DIR__ . '/tick/level.php';
$levelResult = tick_level($ku);
$bigl = $levelResult['bigl'];
if ($levelResult['kr'] !== null) $kr = $levelResult['kr'];
if ($levelResult['level'] !== null) $level = $levelResult['level'];
echo $levelResult['message'];
unset($levelResult);
