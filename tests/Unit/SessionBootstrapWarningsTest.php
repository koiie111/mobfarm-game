<?php

use PHPUnit\Framework\TestCase;

final class SessionBootstrapWarningsTest extends TestCase
{
    public function testGuestAndDeletedSessionDoNotEmitBootstrapWarnings(): void
    {
        foreach ([null, 999999] as $id) {
            $source = <<<'CODE'
$_SESSION=[];
$id=$argv[1];
if ($id !== 'guest') $_SESSION['id_user']=(int)$id;
error_reporting(E_ALL);
set_error_handler(static function ($severity,$message,$file,$line) {
    throw new ErrorException($message,0,$severity,$file,$line);
});
require 'inc/start_sess.php';
echo json_encode(['user'=>$ku,'queries'=>db_query_stats()['number'],'time'=>is_numeric(db_query_stats()['time']),'session_keys'=>array_keys($_SESSION)]);
CODE;
            $proc=proc_open([PHP_BINARY, '-r', $source, $id===null ? 'guest' : (string)$id], [1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__,2));
            $this->assertIsResource($proc);
            $out=stream_get_contents($pipes[1]);
            $err=stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $this->assertSame(0, proc_close($proc), $err);
            $result=json_decode($out,true,512,JSON_THROW_ON_ERROR);
            $this->assertSame(['user'=>null,'queries'=>1,'time'=>true], array_intersect_key($result,array_flip(['user','queries','time'])));
            $this->assertNotContains('sql_number',$result['session_keys']);
            $this->assertNotContains('sql_time',$result['session_keys']);
            $this->assertNotContains('sql_log',$result['session_keys']);
        }
    }
    public function testMissingEnvironmentAndLocalConfigFailsClosed(): void
    {
        if (is_file(dirname(__DIR__,2) . '/inc/config.local.php')) {
            $this->markTestSkipped('Проверка отсутствующего конфига выполняется только без локального файла.');
        }
        $env=getenv();
        foreach (['DB_HOST','DB_USER','DB_PASSWORD','DB_NAME'] as $key) unset($env[$key]);
        $source = <<<'CODE'
$_SESSION=[];
register_shutdown_function(static function () { echo '|status='.http_response_code(); });
require 'inc/start_sess.php';
echo '|connected';
CODE;
        $proc=proc_open([PHP_BINARY,'-r',$source], [1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__,2), $env);
        $this->assertIsResource($proc);
        $out=stream_get_contents($pipes[1]);
        $err=stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($proc), $err);
        $this->assertSame('Ошибка конфигурации базы данных.|status=500', $out);
        $this->assertStringNotContainsString('Undefined variable', $err);
        $this->assertStringNotContainsString('connected', $out);
    }

}
