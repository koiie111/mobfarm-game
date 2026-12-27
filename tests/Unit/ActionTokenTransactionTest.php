<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/lib/action_token.php';

final class ActionTokenTransactionTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testRollbackRestoresTokenAndCommitConsumesIt(): void
    {
        session_start();
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY, user_id INT UNSIGNED NOT NULL, scope VARCHAR(128) NOT NULL, expires INT UNSIGNED NOT NULL, KEY(expires)) ENGINE=InnoDB');
        $token=action_token_issue(3,'buy_plant');
        $oldSession=$_SESSION['action_tokens'];
        db_tx(static function () use ($token) {
            self::assertTrue(action_token_consume_tx(3,'buy_plant',$token));
            return false;
        });
        self::assertTrue(db_tx(static fn() => action_token_consume_tx(3,'buy_plant',$token)));
        $_SESSION['action_tokens']=$oldSession; // снимок сессии, восстановленный после успешного COMMIT
        self::assertFalse(db_tx(static fn() => action_token_consume_tx(3,'buy_plant',$token)));
        self::assertSame('1',(string)db_val('SELECT COUNT(*) FROM kolhoz_action_claim'));
        self::assertSame(strtoupper(hash('sha256',$token)),(string)db_val('SELECT HEX(token_hash) FROM kolhoz_action_claim'));
        self::assertSame(409,http_response_code());
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try { self::assertFalse(db_tx(static fn() => action_token_consume_tx(3,'buy_plant',$token))); }
        finally { mysqli_report(MYSQLI_REPORT_OFF); }
        self::assertSame(409,http_response_code());
        $next=action_token_issue(3,'buy_plant');
        try {
            db_tx(static function () use ($next): void {
                self::assertTrue(action_token_consume_tx(3,'buy_plant',$next));
                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException $e) { self::assertSame('rollback',$e->getMessage()); }
        self::assertTrue(db_tx(static fn() => action_token_consume_tx(3,'buy_plant',$next)));
        $now=time();
        db_exec("INSERT INTO kolhoz_action_claim VALUES (UNHEX(?),3,'buy_plant',?),(UNHEX(?),3,'buy_plant',?)", [str_repeat('a',64),$now-ACTION_TOKEN_CLAIM_RETENTION-1,str_repeat('b',64),$now-ACTION_TOKEN_CLAIM_RETENTION]);
        self::assertSame(1,action_token_purge_expired($now));
        self::assertSame('1',(string)db_val("SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)",[str_repeat('b',64)]));
        db_exec('DROP TEMPORARY TABLE kolhoz_action_claim');
        session_write_close();
    }
}
