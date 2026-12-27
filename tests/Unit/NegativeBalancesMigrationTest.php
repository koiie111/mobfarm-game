<?php
use PHPUnit\Framework\TestCase;
final class NegativeBalancesMigrationTest extends TestCase
{
    private ?mysqli $db=null;
    private string $schema='';
    private int $mode=0;
    private array $env=[];
    protected function setUp(): void
    {
        if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED')!=='1' || getenv('DB_NAME')!=='kolhoz_test') self::markTestSkipped('Requires isolated anonymous MySQL');
        $this->mode=(new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db=new mysqli(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME);
        $this->schema='kolhoz_test_numeric_'.bin2hex(random_bytes(4));
        $this->db->query("CREATE DATABASE `{$this->schema}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->db->select_db($this->schema);
        $this->db->query('CREATE TABLE kolhoz_user (id INT NOT NULL PRIMARY KEY, money DECIMAL(65,6) NOT NULL DEFAULT 0, rubies DECIMAL(65,6) NOT NULL DEFAULT 0, euro DECIMAL(65,0) NOT NULL DEFAULT 0, zkl DECIMAL(65,0) NOT NULL DEFAULT 0, almaz DECIMAL(65,0) NOT NULL DEFAULT 0, rating DECIMAL(65,6) NOT NULL DEFAULT 0) ENGINE=InnoDB');
        foreach (['MIGRATION_NUMERIC_WRITES_STOPPED','MIGRATION_NUMERIC_BACKUP_VERIFIED'] as $key) {$this->env[$key]=getenv($key); putenv($key.'=1');}
    }
    protected function tearDown(): void
    {
        if ($this->db!==null) {if ($this->schema!=='') $this->db->query("DROP DATABASE `{$this->schema}`"); $this->db->close();}
        if ($this->db!==null) mysqli_report($this->mode);
        foreach ($this->env as $key=>$value) putenv($value===false ? $key : $key.'='.$value);
    }
    private function apply(string $file): void {(require __DIR__.'/../../migrations/'.$file)($this->db);}
    public function testExactAuditRepeatAndCheckRejectsNegativeWithoutAffectingBigValues(): void
    {
        $this->db->query("INSERT INTO kolhoz_user (id,money,rubies,euro,zkl,almaz,rating) VALUES (1,-123456789012345678901234567890.123456,-0.000001,-50000000000000000000,-2,-3,-4.500000),(2,50000000000000000000.123456,1.250000,50000000000000000000,1,2,3.500000)");
        $this->apply('0035_negative_player_balances.php');
        $this->apply('0035_negative_player_balances.php');
        $rows=[]; foreach ($this->db->query('SELECT currency,previous_value FROM player_balance_correction_log ORDER BY id') as $row) $rows[$row['currency']]=$row['previous_value'];
        self::assertSame(['money'=>'-123456789012345678901234567890.123456','rubies'=>'-0.000001','euro'=>'-50000000000000000000','zkl'=>'-2','almaz'=>'-3'],$rows);
        self::assertSame('0.000000',$this->db->query('SELECT money FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('-4.500000',$this->db->query('SELECT rating FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('50000000000000000000.123456',$this->db->query('SELECT money FROM kolhoz_user WHERE id=2')->fetch_row()[0]);
        $this->apply('0036_nonnegative_player_balances.php'); $this->apply('0036_nonnegative_player_balances.php');
        foreach (['money','rubies','euro','zkl','almaz'] as $field) {
            try {$this->db->query("UPDATE kolhoz_user SET `$field`=-1 WHERE id=2"); self::fail('negative accepted');}
            catch (mysqli_sql_exception $e) {self::assertSame(3819,$e->getCode());}
        }
        self::assertSame('50000000000000000000',$this->db->query('SELECT euro FROM kolhoz_user WHERE id=2')->fetch_row()[0]);
        $this->db->query("INSERT IGNORE INTO kolhoz_user (id,money) VALUES (3,-1)");
        self::assertGreaterThan(0,mysqli_warning_count($this->db));
        self::assertSame('0',$this->db->query('SELECT COUNT(*) FROM kolhoz_user WHERE id=3')->fetch_row()[0]);
    }
    public function testPreflightRejectsBeforeAnyBalanceChange(): void
    {
        $this->db->query('ALTER TABLE kolhoz_user MODIFY almaz BIGINT NOT NULL DEFAULT 0');
        $this->db->query('INSERT INTO kolhoz_user (id,money) VALUES (1,-12.500000)');
        try {$this->apply('0035_negative_player_balances.php'); self::fail('incompatible schema accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('almaz',$e->getMessage());}
        self::assertSame('-12.500000',$this->db->query('SELECT money FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('0',$this->db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log'")->fetch_row()[0]);
    }
    public function testCorrectionRejectsUnsignedTypeBeforeCreatingAudit(): void
    {
        $this->db->query('ALTER TABLE kolhoz_user MODIFY rubies DECIMAL(65,6) UNSIGNED NOT NULL DEFAULT 0');
        $this->db->query('INSERT INTO kolhoz_user (id,money) VALUES (1,-12.500000)');
        try {$this->apply('0035_negative_player_balances.php'); self::fail('unsigned schema accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('rubies',$e->getMessage());}
        self::assertSame('-12.500000',$this->db->query('SELECT money FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('0',$this->db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log'")->fetch_row()[0]);
    }
    public function testConstraintsRejectUnsignedTypeBeforeDdl(): void
    {
        $this->apply('0035_negative_player_balances.php');
        $this->db->query('ALTER TABLE kolhoz_user MODIFY rubies DECIMAL(65,6) UNSIGNED NOT NULL DEFAULT 0');
        try {$this->apply('0036_nonnegative_player_balances.php'); self::fail('unsigned schema accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('rubies',$e->getMessage());}
        self::assertSame('0',$this->db->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND CONSTRAINT_TYPE='CHECK'")->fetch_row()[0]);
    }
    public function testConstraintsRejectNonzeroDefaultBeforeDdl(): void
    {
        $this->apply('0035_negative_player_balances.php');
        $this->db->query('ALTER TABLE kolhoz_user MODIFY rubies DECIMAL(65,6) NOT NULL DEFAULT 1');
        try {$this->apply('0036_nonnegative_player_balances.php'); self::fail('nonzero default accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('rubies',$e->getMessage());}
        self::assertSame('0',$this->db->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND CONSTRAINT_TYPE='CHECK'")->fetch_row()[0]);
    }
    public function testExistingIncompatibleAuditTableStopsBeforeUpdates(): void
    {
        $this->db->query('CREATE TABLE player_balance_correction_log (id INT PRIMARY KEY) ENGINE=InnoDB');
        $this->db->query('INSERT INTO kolhoz_user (id,money) VALUES (1,-7.125000)');
        try {$this->apply('0035_negative_player_balances.php'); self::fail('incompatible audit accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('audit',$e->getMessage());}
        self::assertSame('-7.125000',$this->db->query('SELECT money FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
    }
    public function testFailedUpdateRollsBackAuditAndPriorCorrections(): void
    {
        $this->db->query('ALTER TABLE kolhoz_user ADD CONSTRAINT test_nonzero_rubies CHECK (rubies <> 0)');
        $this->db->query('INSERT INTO kolhoz_user (id,money,rubies) VALUES (1,-12.500000,-1.250000)');
        try {$this->apply('0035_negative_player_balances.php'); self::fail('expected CHECK failure');}
        catch (mysqli_sql_exception $e) {self::assertSame(3819,$e->getCode());}
        self::assertSame('-12.500000',$this->db->query('SELECT money FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('-1.250000',$this->db->query('SELECT rubies FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
        self::assertSame('0',$this->db->query('SELECT COUNT(*) FROM player_balance_correction_log')->fetch_row()[0]);
    }
    public function testCheckPreflightRejectsNegativeBeforeDdl(): void
    {
        $this->apply('0035_negative_player_balances.php');
        $this->db->query('INSERT INTO kolhoz_user (id,euro) VALUES (1,-1)');
        try {$this->apply('0036_nonnegative_player_balances.php'); self::fail('negative accepted');}
        catch (RuntimeException $e) {self::assertStringContainsString('euro',$e->getMessage());}
        self::assertSame('0',$this->db->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND CONSTRAINT_TYPE='CHECK'")->fetch_row()[0]);
        self::assertSame('-1',$this->db->query('SELECT euro FROM kolhoz_user WHERE id=1')->fetch_row()[0]);
    }
}
