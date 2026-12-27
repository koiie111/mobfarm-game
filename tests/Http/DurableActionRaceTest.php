<?php
final class DurableActionRaceTest extends HttpTestCase
{
    public function testClonedSessionsCannotCommitSameNonceConcurrently(): void
    {
        self::resetDb();
        $dir=sys_get_temp_dir().'/eco06_'.bin2hex(random_bytes(6));
        self::assertTrue(mkdir($dir));
        $token=bin2hex(random_bytes(32)); $workers=[];
        try {
            foreach (['worker1','worker2'] as $id) {
                $command=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/action_token/durable_worker.php').' '.escapeshellarg($dir).' '.escapeshellarg($id).' '.escapeshellarg($token);
                $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
                self::assertIsResource($process); $workers[]=[$process,$pipes];
            }
            $out=[];
            foreach ($workers as [$process,$pipes]) {
                fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
                self::assertSame(0,proc_close($process),$stderr); $out[]=$stdout;
            }
            sort($out); self::assertSame(['409','ok'],$out);
            self::assertSame('1',(string)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$token)]));
        } finally {
            foreach (glob($dir.'/*') as $file) unlink($file);
            rmdir($dir);
        }
    }
}
