<?php

final class ErrorHandlingTest extends \PHPUnit\Framework\TestCase
{
    private function request(bool $debug, string $case = '', ?string $localConfig = null): array
    {
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);
        self::assertIsResource($socket);
        $address=stream_socket_get_name($socket,false); fclose($socket);
        $log=tempnam(sys_get_temp_dir(),'arch08_');
        $env=getenv();
        if ($localConfig !== null) { unset($env['APP_DEBUG']); $env['TEST_LOCAL_CONFIG']=$localConfig; }
        else { $env['APP_DEBUG']=$debug?'1':'0'; unset($env['TEST_LOCAL_CONFIG']); }
        $root=realpath(__DIR__.'/../Support/errors');
        $proc=proc_open([PHP_BINARY,'-d','log_errors=1','-d','error_log='.$log,'-S',$address,'-t',$root],
            [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,$env);
        self::assertIsResource($proc);
        try {
            $response=false; $headers=[];
            for ($i=0;$i<100;$i++) {
                $ch=curl_init('http://'.$address.'/serve.php?token=TOKEN_QUERY_SECRET&password=PASSWORD_QUERY_SECRET&case='.$case);
                curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>2]);
                $response=curl_exec($ch);
                if ($response!==false) { $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); break; }
                usleep(20000);
            }
            self::assertNotFalse($response,'Тестовый сервер не запустился');
            return [$code,$response,file_get_contents($log)];
        } finally {
            proc_terminate($proc); foreach($pipes as $pipe) fclose($pipe); proc_close($proc); unlink($log);
        }
    }

    public function testProduction500IsFriendlyAndLogsNoSecrets(): void
    {
        [$status,$response,$log]=$this->request(false);
        self::assertSame(500,$status);
        self::assertStringContainsString('Что-то пошло не так',$response);
        self::assertMatchesRegularExpression('/[a-f0-9]{32}/',$response);
        preg_match('/[a-f0-9]{32}/',$response,$m);
        self::assertStringContainsString($m[0],$log);
        self::assertStringContainsString('"user_id":42',$log);
        foreach (['PASSWORD_SECRET','WARNING_SECRET_TOKEN','TOKEN_QUERY_SECRET','PASSWORD_QUERY_SECRET','PRIVATE_BUFFER_SECRET','SELECT PRIVATE'] as $secret) {
            self::assertStringNotContainsString($secret,$response);
            self::assertStringNotContainsString($secret,$log);
        }
    }

    public function testDebugDetailsRequireExplicitFlagAndDoNotIncludeSecrets(): void
    {
        [$status,$response,$log]=$this->request(true);
        self::assertSame(500,$status);
        self::assertStringContainsString('RuntimeException',$response);
        self::assertStringContainsString('serve.php',$response);
        self::assertStringNotContainsString('PASSWORD_SECRET',$response);
        self::assertStringNotContainsString('PASSWORD_SECRET',$log);
    }
    public function testFatalUserErrorStopsExecutionWithoutExposingMessage(): void
    {
        [$status,$response,$log]=$this->request(false,'fatal');
        self::assertSame(500,$status);
        self::assertStringContainsString('Что-то пошло не так',$response);
        self::assertStringContainsString('"severity":'.E_USER_ERROR, $log);
        self::assertStringContainsString('"exception_class":"ErrorException"', $log);
        foreach (['FATAL_SECRET','PRIVATE_BUFFER_SECRET','PASSWORD_SECRET'] as $secret) {
            self::assertStringNotContainsString($secret,$response);
            self::assertStringNotContainsString($secret,$log);
        }
    }

    public function testLocalDebugFlagIsReadAfterHandlerInstallation(): void
    {
        $file=tempnam(sys_get_temp_dir(),'arch07_');
        file_put_contents($file, "<?php ".'$app_config'."=['APP_DEBUG'=>true];");
        try {
            [$status,$response,$log]=$this->request(false,'',$file);
            self::assertSame(500,$status);
            self::assertStringContainsString('RuntimeException',$response);
            self::assertStringNotContainsString('PASSWORD_SECRET',$response);
            self::assertStringNotContainsString('PASSWORD_SECRET',$log);
        } finally { unlink($file); }
    }

}
