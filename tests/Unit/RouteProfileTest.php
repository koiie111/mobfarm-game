<?php

final class RouteProfileTest extends HttpTestCase
{
    public function testTargetExistenceThresholdAndPriorityOnRealDatabase(): void
    {
        self::resetDb();
        $this->setUser('t_novice', ['level' => 5]);
        $env = getenv();
        $env['DB_NAME'] = 'kolhoz_test';
        $process = proc_open([PHP_BINARY, __DIR__ . '/../Support/routes/profile.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, sys_get_temp_dir(), $env);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $err);
        self::assertSame(['uc', null, 'uf', 'user', 'communication', 'presents', 'communication', 'dostig', null, 'perevod2', 'user', 2, 1], json_decode($out, true, 512, JSON_THROW_ON_ERROR));
    }
}
