<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../inc/bootstrap.php';
require_once __DIR__.'/../inc/lib/action_token.php';

try {
    bootstrap_cli();
    $lock = "CONCAT('claims:', LEFT(SHA2(DATABASE(),256),50))";
    if ((int)db_val("SELECT GET_LOCK($lock,0)") !== 1) exit(75);
    try {
        $started = hrtime(true);
        $now = time();
        $cutoff = $now - ACTION_TOKEN_CLAIM_RETENTION;
        $total = 0;
        // Не задерживаем другие задания при большом накопленном журнале.
        do {
            $count = action_token_purge_expired($now);
            $total += $count;
        } while ($count === 1000 && $total < 50000 && hrtime(true)-$started < 20000000000);
        $left = db_val('SELECT COUNT(*) FROM kolhoz_action_claim WHERE expires < ?', [$cutoff]);
        if ($left === null) throw new RuntimeException();
        $seconds = max(0.000001, (hrtime(true)-$started)/1e9);
        printf("deleted=%d remaining=%d seconds=%.3f rows_per_second=%.1f\n", $total, $left, $seconds, $total/$seconds);
    } finally {
        db_val("SELECT RELEASE_LOCK($lock)");
    }
} catch (Throwable) {
    fwrite(STDERR,"Не удалось очистить журнал подтверждений.\n");
    exit(1);
}
