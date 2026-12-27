<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/lib/manual_food_request.php';
final class ManualFoodRequestTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testExistingTwoElementCallbackIsSupported(): void
    {
        session_start();
        self::assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY,user_id INT NOT NULL,scope VARCHAR(128) NOT NULL,expires INT NOT NULL) ENGINE=InnoDB');
        db_exec('INSERT INTO kolhoz_user VALUES (3)');
        $token=action_token_issue(3,'test_food');
        self::assertSame([7,false],manual_food_request(3,'test_food',$token,static fn(): array => [7,false]));
        session_write_close();
    }
}
