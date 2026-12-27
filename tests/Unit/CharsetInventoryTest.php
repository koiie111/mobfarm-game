<?php

use PHPUnit\Framework\TestCase;

final class CharsetInventoryTest extends TestCase
{
    public function testCountsNonAsciiBytesWithoutPrintingValues(): void
    {
        $db = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $table = 'charset_probe_' . bin2hex(random_bytes(4));
        $db->query("CREATE TABLE `$table` (c VARCHAR(20) CHARACTER SET cp1251, l VARCHAR(20) CHARACTER SET latin1)");
        try {
            // Синтетические данные; один ASCII, один не-ASCII и один NULL в каждом столбце.
            $db->query("INSERT INTO `$table` VALUES ('ASCII', 'ASCII'),
                (CONVERT(0xCFF0E8E2E5F2 USING cp1251), CONVERT(0xE9 USING latin1)), (NULL, NULL)");
            $command = [PHP_BINARY, __DIR__ . '/../../docker/charset-inventory.php'];
            $env = array_merge($_ENV, [
                'DB_HOST' => TEST_DB_HOST, 'DB_USER' => TEST_DB_USER,
                'DB_PASSWORD' => TEST_DB_PASSWORD, 'DB_NAME' => TEST_DB_NAME,
            ]);
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
            self::assertIsResource($process);
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $err);
            self::assertStringContainsString("$table.c cp1251 cp1251_general_ci varchar(20) non_ascii=1", $out);
            self::assertStringContainsString("$table.l latin1 latin1_swedish_ci varchar(20) non_ascii=1", $out);
            self::assertStringNotContainsString('ASCII', $out);
        } finally {
            $db->query("DROP TABLE `$table`");
            $db->close();
        }
    }
}
