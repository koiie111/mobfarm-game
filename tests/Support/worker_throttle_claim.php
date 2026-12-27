<?php
require __DIR__.'/test_db_guard.php';
require __DIR__.'/../../inc/db.php';
require __DIR__.'/../../inc/lib/worker_throttle.php';
if (!db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test')) throw new RuntimeException('Test DB unavailable');
echo worker_tick_claim(3,$argv[1] === 'now' ? null : (int)$argv[1],1) ? 'claimed' : 'skipped';
