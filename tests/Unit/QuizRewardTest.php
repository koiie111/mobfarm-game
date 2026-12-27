<?php
final class QuizRewardTest extends \PHPUnit\Framework\TestCase
{
    private function answer(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/quiz/answer.php').' '.escapeshellarg($mode);
        exec($cmd,$output,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$output),true); $this->assertIsArray($row); return $row;
    }
    public function testQuestionOffsetNeverReachesTheRowCount(): void
    {
        $this->assertSame([['vopros'=>'1']],$this->answer('first'));
        $this->assertSame([],$this->answer('empty'));
    }

    public function testWinnerReceivesBothCurrenciesOnlyOnce(): void
    {
        $this->assertSame([['money'=>'100','rubies'=>'100'],['money'=>'210','rubies'=>'205'],'1'],$this->answer('repeat'));
    }
    public function testUnknownQuizStageDoesNotCreateAResultOrReward(): void
    {
        $this->assertSame([['money'=>'100','rubies'=>'100'],['money'=>'200','rubies'=>'200'],'0'],$this->answer('invalid_stage'));
    }
    public function testFailureRollsBackRewardAndResult(): void
    {
        $this->assertSame([['money'=>'100','rubies'=>'100'],['money'=>'200','rubies'=>'200'],'0'],$this->answer('fail'));
    }
}
