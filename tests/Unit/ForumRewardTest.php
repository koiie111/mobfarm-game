<?php
final class ForumRewardTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/forum/comment.php').' '.escapeshellarg($mode);
        exec($cmd,$output,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$output),true); $this->assertIsArray($row); return $row;
    }
    public function testRewardAndCommentAreOneTransaction(): void
    {
        $this->assertSame(['money'=>'210','rubies'=>'110','forumpost'=>'1','updated'=>'123','old_visit'=>0,'comments'=>2],$this->action('ok'));
        foreach (['fail_comment','fail_rubies','fail_money','fail_counter','fail_topic','fail_visit'] as $mode) $this->assertSame(['money'=>'200','rubies'=>'100','forumpost'=>'0','updated'=>'0','old_visit'=>1,'comments'=>1],$this->action($mode));
        $this->assertSame(['money'=>'210','rubies'=>'110','forumpost'=>'9007199254740994','updated'=>'123','old_visit'=>0,'comments'=>2],$this->action('large'));
        $this->assertSame(['money'=>'200','rubies'=>'100','forumpost'=>str_repeat('9',65),'updated'=>'0','old_visit'=>1,'comments'=>1],$this->action('overflow'));
    }
}
