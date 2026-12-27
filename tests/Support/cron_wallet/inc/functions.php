<?php
require $GLOBALS['cron_source_root'] . '/inc/lib/wallet.php';
function update_mc($rating): void {}
if (!empty($GLOBALS['cron_stale'])) db_exec('UPDATE `kolhoz_user` SET `rating` = 1000 WHERE `id` = 3');
if (in_array($GLOBALS['cron_mode'] ?? '', ['plant', 'cultivate', 'soil'], true)) db_exec('UPDATE `kolhoz_user` SET `money` = 0 WHERE `id` = 3');
