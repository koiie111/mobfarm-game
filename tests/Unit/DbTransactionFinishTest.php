<?php
final class DbTransactionFinishTest extends \PHPUnit\Framework\TestCase
{
    public function testFinishFailuresClearStateAndRunRollbackCallbacks(): void
    {
        foreach (['commit_throw'=>'RuntimeException:commit failure','commit_and_rollback'=>'RuntimeException:commit failure','commit_false'=>'RuntimeException:Не удалось завершить транзакцию','rollback_throw'=>'RuntimeException:rollback failure','rollback_false'=>'RuntimeException:Не удалось откатить транзакцию','original_and_rollback'=>'LogicException:original failure','sql_and_rollback'=>'RuntimeException:Не удалось выполнить запрос к базе данных'] as $mode=>$error) {
            $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/db/tx_finish_failures.php').' '.escapeshellarg($mode);
            exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertSame(['error'=>$error,'events'=>['restored'],'depth'=>0,'commit'=>0,'rollback'=>0,'second'=>42],$row); $out=[];
        }
    }
}
