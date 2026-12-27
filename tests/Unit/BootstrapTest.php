<?php
declare(strict_types=1);

final class BootstrapTest extends HttpTestCase
{
    private function runCli(array $command, array $env): array
    {
        $process = proc_open($command, [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, sys_get_temp_dir(), $env);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        return [proc_close($process), $out, $err];
    }

    public function testCliBootstrapHasNoSessionOrUserAndHonoursTimezone(): void
    {
        $env = getenv();
        $env['DB_NAME'] = 'kolhoz_test';
        unset($env['APP_TIMEZONE']);
        [$status, $output, $error] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/cli.php'], $env);
        self::assertSame(0, $status, $error);
        $state = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(date_default_timezone_get(), $state['timezone']);
        self::assertSame(PHP_SESSION_NONE, $state['session']);
        self::assertFalse($state['session_data']);
        self::assertFalse($state['user']);
        self::assertTrue($state['db']);
        $env['APP_TIMEZONE'] = 'America/New_York';
        [$status, $output, $error] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/cli.php'], $env);
        self::assertSame(0, $status, $error);
        $state = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('America/New_York', $state['timezone']);
        self::assertSame('-05:00', $state['offset']);
        $env['APP_TIMEZONE'] = 'not/a/timezone';
        [$status] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/cli.php'], $env);
        self::assertNotSame(0, $status);
    }

    public function testWebBootstrapInitialisesSessionAndConfiguredTimezone(): void
    {
        $env = getenv(); $env['DB_NAME'] = 'kolhoz_test'; $env['APP_TIMEZONE'] = 'America/New_York'; unset($env['HTTPS']);
        [$status, $output, $error] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/web.php'], $env);
        self::assertSame(0, $status, $error);
        $state = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(PHP_SESSION_ACTIVE, $state['session']);
        self::assertNull($state['user']);
        self::assertTrue($state['admin']);
        self::assertSame('America/New_York', $state['timezone']);
        self::assertSame('-05:00', $state['offset']);
        self::assertTrue($state['cookies']['httponly']);
        self::assertSame('Lax', $state['cookies']['samesite']);
        self::assertFalse($state['cookies']['secure']);
        $env['HTTPS'] = 'on';
        [$status, $output, $error] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/web.php'], $env);
        self::assertSame(0, $status, $error);
        $state = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($state['cookies']['secure']);
    }

    public function testCronScriptsRunFromAnotherDirectory(): void
    {
        self::resetDb();
        self::db()->query('UPDATE kolhoz_user SET gardener = 0');
        $env = getenv();
        $env['DB_NAME'] = 'kolhoz_test';
        foreach (['g1.php', 'g2.php', 'g3.php', 'optimize.php'] as $name) {
            [$status, , $error] = $this->runCli([PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/../Support/test_db_guard.php', __DIR__ . '/../../_cron/' . $name], $env);
            self::assertSame(0, $status, $name . ': ' . $error);
            self::assertStringNotContainsString('Failed opening', $error, $name);
        }
    }

    public function testAuthRetentionPreservesRecentRecordsAndRejectsShortWindow(): void
    {
        self::resetDb();
        $this->dbExec("INSERT INTO kolhoz_login_attempts (nick, time) VALUES ('old', 1), ('recent', UNIX_TIMESTAMP())");
        $this->dbExec("INSERT INTO kolhoz_password_reset (id_user, token_hash, expires, created)
            VALUES (3, 'old', 1, 1), (3, 'recent', UNIX_TIMESTAMP() - 60, 1), (3, 'valid', UNIX_TIMESTAMP() + 3600, 1)");
        self::assertSame(403, $this->get('_cron/auth_retention.php')['code']);
        $command = [PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/../Support/test_db_guard.php',
            __DIR__ . '/../../_cron/auth_retention.php'];
        $env = getenv();
        $env['DB_NAME'] = 'kolhoz_test';
        $env['LOGIN_WINDOW'] = '600';
        $env['LOGIN_KEEP'] = '599';
        [$status] = $this->runCli($command, $env);
        self::assertNotSame(0, $status);
        self::assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_login_attempts'));
        self::assertSame(3, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_password_reset'));
        $env['LOGIN_KEEP'] = '600';
        for ($run = 0; $run < 2; $run++) {
            [$status, , $error] = $this->runCli($command, $env);
            self::assertSame(0, $status, $error);
            self::assertSame('recent', $this->dbValue('SELECT GROUP_CONCAT(nick) FROM kolhoz_login_attempts'));
            self::assertSame('recent,valid', $this->dbValue('SELECT GROUP_CONCAT(token_hash ORDER BY id) FROM kolhoz_password_reset'));
        }
    }

    public function testCronWateringFromAnotherDirectoryUsesRealSeed(): void
    {
        self::resetDb();
        $db = self::db();
        $db->query('UPDATE kolhoz_user SET gardener = 0');
        $db->query("UPDATE kolhoz_user SET gardener = '1', garden_time = " . (time() + 3600) . ' WHERE id = 3');
        $db->query('DELETE FROM kolhoz_ground WHERE id_user = 3');
        $db->query("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,1,'1'," . (time() + 3600) . ',0)');
        $env = getenv(); $env['DB_NAME'] = 'kolhoz_test';
        [$status, , $error] = $this->runCli([PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/../Support/test_db_guard.php', __DIR__ . '/../../_cron/g1.php'], $env);
        self::assertSame(0, $status, $error);
        self::assertGreaterThan(time(), (int)$this->dbValue('SELECT time_water FROM kolhoz_ground WHERE id_user = 3'));
    }

    public function testWrongDatabaseIsRejectedBeforeConnection(): void
    {
        $env = getenv();
        $env['DB_NAME'] = 'not_kolhoz_test';
        [$status, , $error] = $this->runCli([PHP_BINARY, __DIR__ . '/../Support/bootstrap/cli.php'], $env);
        self::assertNotSame(0, $status);
        self::assertStringContainsString('только kolhoz_test', $error);
    }
}
