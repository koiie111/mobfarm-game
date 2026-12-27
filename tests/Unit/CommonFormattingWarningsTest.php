<?php

use PHPUnit\Framework\TestCase;

final class CommonFormattingWarningsTest extends TestCase
{
    public function testMissingAuthorsAndInvalidTextKeepSafeMarkupWithoutWarnings(): void
    {
        HttpTestCase::resetDb();
        $source=<<<'CODE'
$_SESSION=[];
require 'inc/start_sess.php';
require 'inc/functions.php';
error_reporting(E_ALL);
set_error_handler(static function ($severity,$message,$file,$line) {
    throw new ErrorException($message,0,$severity,$file,$line);
});
$missing=nc(999999);
ob_start(); on_k(999999); $missingIcon=ob_get_clean();
$existing=nc(3);
ob_start(); on_k(3); $existingIcon=ob_get_clean();
$text=output_text('[b]Мир[/b] <script>x</script>',999999);
$empty=output_text(null,999999);
$arrayText=output_text(['x'],999999);
echo json_encode(['missing'=>$missing,'missingIcon'=>$missingIcon,'existing'=>$existing,'existingIcon'=>$existingIcon,'text'=>$text,'empty'=>$empty,'arrayText'=>$arrayText,'null'=>hsc(null),'array'=>hsc(['x']),'object'=>hsc(new stdClass())], JSON_THROW_ON_ERROR);
CODE;
        $proc=proc_open([PHP_BINARY,'-r',$source], [1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__,2));
        $this->assertIsResource($proc);
        $out=stream_get_contents($pipes[1]);
        $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proc), $err);
        $result=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('Удалённый игрок', $result['missing']);
        $this->assertSame('', $result['missingIcon']);
        $this->assertStringContainsString('t_mid', $result['existing']);
        $this->assertStringContainsString('<img ', $result['existingIcon']);
        $this->assertStringContainsString('<b>Мир</b>', $result['text']);
        $this->assertStringContainsString('&lt;script&gt;', $result['text']);
        $this->assertStringNotContainsString('<script>', $result['text']);
        $this->assertSame("<span class='nick'></span>", $result['empty']);
        $this->assertSame("<span class='nick'></span>", $result['arrayText']);
        $this->assertSame('', $result['null']);
        $this->assertSame('', $result['array']);
        $this->assertSame('', $result['object']);
    }
}
