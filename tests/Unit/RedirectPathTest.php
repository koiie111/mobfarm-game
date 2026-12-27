<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../inc/lib/redirect.php';

final class RedirectPathTest extends TestCase
{
    public function testPathsPreserveInstallationAndExternalDestinations(): void
    {
        self::assertSame('/farm/?myfarm', redirect_absolute_path('?myfarm', '/farm/?old=1', '/farm/index.php'));
        self::assertSame('/farm/index.php?myfarm', redirect_absolute_path('?myfarm', '/farm/index.php?old=1', '/farm/index.php'));
        self::assertSame('/farm/?myfarm', redirect_absolute_path('/?myfarm', '/farm/?ok', '/farm/index.php'));
        self::assertSame('/?myfarm', redirect_absolute_path('/?myfarm', '/?ok', '/index.php'));
        self::assertSame('/farm/path?x', redirect_absolute_path('/farm/path?x', '/farm/', '/farm/index.php'));
        self::assertSame('/farm/help.php', redirect_absolute_path('help.php', '/farm/', '/farm/index.php'));
        self::assertSame('/farm/404.html', redirect_absolute_path('/404.html', '/farm/', '/farm/index.php'));
        self::assertSame('https://example.test/x', redirect_absolute_path('https://example.test/x', '/farm/', '/farm/index.php'));
        self::assertSame('/farm/index.php?x', redirect_absolute_path('?x', '//evil.test/', '/farm/index.php'));
    }

    public function testRealHttpHeaderAndStatus(): void
    {
        $socket=stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertIsResource($socket, $error);
        $address=stream_socket_get_name($socket, false);
        fclose($socket);
        $process=proc_open([PHP_BINARY, '-S', $address, __DIR__.'/../Support/redirect/server.php'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        try {
            $response=false;
            for ($i=0; $i<100; $i++) {
                $ch=curl_init('http://'.$address.'/farm/');
                curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>1]);
                $response=curl_exec($ch);
                $code=curl_getinfo($ch,CURLINFO_HTTP_CODE);
                unset($ch);
                if ($response !== false) break;
                usleep(20000);
            }
            self::assertIsString($response);
            self::assertSame(303, $code);
            self::assertMatchesRegularExpression('~^Location: /farm/\?myfarm\r?$~mi', $response);
        } finally {
            proc_terminate($process);
            foreach ($pipes as $pipe) fclose($pipe);
            proc_close($process);
        }
    }
}
