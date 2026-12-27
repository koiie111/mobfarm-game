<?php
final class ForumRealSchemaTest extends \PHPUnit\Framework\TestCase
{
    public function testMigratedForumRewardAndRollback(): void
    {
        if (getenv('MIGRATED_ECONOMY_TEST')!=='1') $this->markTestSkipped('Нужна отдельная анонимная БД с миграцией 0028.');
        $this->assertSame('kolhoz_test',getenv('DB_NAME'));
        HttpTestCase::resetDb();
        foreach (['ok','fail_comment','overflow'] as $mode) {
            $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/forum/real_schema.php').' '.escapeshellarg($mode);
            exec($cmd,$out,$status); $this->assertSame(0,$status, $mode); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row);
            if ($mode==='ok') {
                $this->assertSame('210.000000',$row['money']); $this->assertSame('110.000000',$row['rubies']);
                $this->assertSame('9007199254740994',$row['forumpost']); $this->assertSame(2,$row['comments']); $this->assertSame(0,$row['old_visit']);
            } else {
                $this->assertSame('200.000000',$row['money']); $this->assertSame('100.000000',$row['rubies']);
                $this->assertSame($mode==='overflow'?str_repeat('9',65):'9007199254740993',$row['forumpost']);
                $this->assertSame(1,$row['comments']); $this->assertSame(1,$row['old_visit']);
            }
            $out=[];
        }
    }
}
