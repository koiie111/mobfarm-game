<?php

use PHPUnit\Framework\TestCase;

final class MailRetentionTest extends TestCase
{
    private int $previousReportMode;
    protected function setUp(): void { $this->previousReportMode = (new mysqli_driver())->report_mode; }
    protected function tearDown(): void { mysqli_report($this->previousReportMode); }

    public function testPurgeKeepsBoundaryAndNewerRowsAndIsIdempotent(): void
    {
        require_once __DIR__ . '/../../inc/lib/mail_retention.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->query('CREATE TEMPORARY TABLE kolhoz_mail (id INT PRIMARY KEY, time INT NULL) ENGINE=InnoDB');
        $now = 1800000000;
        $cutoff = $now - 365 * 86400;
        $db->query("INSERT INTO kolhoz_mail VALUES (1," . ($cutoff-1) . "),(2,$cutoff),(3," . ($cutoff+1) . "),(4,NULL),(5,$now)");
        self::assertSame(1, mail_purge_expired($db, $now));
        self::assertSame(0, mail_purge_expired($db, $now));
        self::assertSame(['2','3','4','5'], array_column($db->query('SELECT id FROM kolhoz_mail ORDER BY id')->fetch_all(MYSQLI_ASSOC), 'id'));
        $db->close();
    }

    public function testCustomRetentionKeepsBoundary(): void
    {
        require_once __DIR__ . '/../../inc/lib/mail_retention.php';
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $db->query('CREATE TEMPORARY TABLE kolhoz_mail (id INT PRIMARY KEY, time INT NULL) ENGINE=InnoDB');
        $now=1800000000; $cutoff=$now-30*86400;
        $db->query("INSERT INTO kolhoz_mail VALUES (1,".($cutoff-1)."),(2,$cutoff)");
        self::assertSame(1,mail_purge_expired($db,$now,30));
        self::assertSame(['2'],array_column($db->query('SELECT id FROM kolhoz_mail')->fetch_all(MYSQLI_ASSOC),'id'));
        $db->close();
    }

    public function testPageRequestNeverDeletesOldMail(): void
    {
        $lines = [];
        exec('php ' . escapeshellarg(__DIR__ . '/../Support/mail_start_retention.php'), $lines, $status);
        self::assertSame(0, $status);
        self::assertSame(['1','2','3'], json_decode(implode("\n", $lines), true, 512, JSON_THROW_ON_ERROR));
    }
}
