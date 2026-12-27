<?php

use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    private string $dir;
    protected function setUp(): void { $this->dir=sys_get_temp_dir().'/mobfarm-config-'.bin2hex(random_bytes(6)); mkdir($this->dir); }
    protected function tearDown(): void { foreach (glob($this->dir.'/*') as $file) unlink($file); rmdir($this->dir); }

    public function testDefaultsAndExplicitPriorityWithLegacyLocalValues(): void
    {
        require_once __DIR__.'/../../inc/config.php';
        $file=$this->dir.'/config.local.php';
        file_put_contents($file, <<<'LOCAL'
<?php
$sot_db_host='local-db'; $sot_db_user_name='local-user'; $sot_db_password='local-pass'; $sot_db_name='local-name';
$sot_base_url='https://local.example/farm';
$app_config=['APP_TIMEZONE'=>'Asia/Tokyo','APP_DEBUG'=>true,'LOGIN_WINDOW'=>900,'GIFT_RATE_LIMIT'=>3,'FEATURE_PAYMENT'=>true];
LOCAL);
        $config=app_config_load($file,['DB_HOST'=>'env-db','DB_PASSWORD'=>'','BASE_URL'=>'https://env.example/game',
            'APP_DEBUG'=>'0','LOGIN_WINDOW'=>'120','FEATURE_PAYMENT'=>'0']);
        self::assertSame('env-db',$config['DB_HOST']); self::assertSame('local-user',$config['DB_USER']);
        self::assertSame('',$config['DB_PASSWORD']); self::assertSame('local-name',$config['DB_NAME']);
        self::assertSame('https://env.example/game',$config['BASE_URL']); self::assertSame('Asia/Tokyo',$config['APP_TIMEZONE']);
        self::assertFalse($config['APP_DEBUG']); self::assertSame(120,$config['LOGIN_WINDOW']);
        self::assertSame(3,$config['GIFT_RATE_LIMIT']); self::assertSame(60,$config['GIFT_RATE_WINDOW_SECONDS']);
        self::assertSame(365,$config['MAIL_RETENTION_DAYS']); self::assertFalse($config['FEATURE_PAYMENT']);
        self::assertFalse($config['FEATURE_ACTIONS']); self::assertFalse($config['DEBUG_SQL']); self::assertFalse($config['DEBUG_PROFILE']);
    }

    public function testMissingLocalAndEmptyEnvironmentKeepExistingBaseAndTimezoneContract(): void
    {
        require_once __DIR__.'/../../inc/config.php';
        $config=app_config_load($this->dir.'/absent.php',['APP_TIMEZONE'=>'','BASE_URL'=>'']);
        self::assertSame('',$config['APP_TIMEZONE']); self::assertSame('',$config['BASE_URL']);
        self::assertNull($config['DB_HOST']); self::assertNull($config['DB_USER']);
        self::assertNull($config['DB_PASSWORD']); self::assertNull($config['DB_NAME']);
        self::assertSame(10,$config['LOGIN_MAX_PER_IP']); self::assertSame(5,$config['LOGIN_MAX_PER_NICK']);
    }

    public function testInvalidValuesFailWithoutLeakingInput(): void
    {
        require_once __DIR__.'/../../inc/config.php';
        foreach ([['LOGIN_WINDOW'=>'SECRET'],['APP_DEBUG'=>'SECRET'],['MAIL_RETENTION_DAYS'=>'0']] as $env) {
            $error=null; try { app_config_load($this->dir.'/absent.php',$env); } catch (InvalidArgumentException $e) { $error=$e; }
            self::assertInstanceOf(InvalidArgumentException::class,$error);
            self::assertStringNotContainsString('SECRET',$error->getMessage());
        }
    }
    public function testActivationUsesSyntheticLocalFileAndEnvironmentWithoutSession(): void
    {
        $file=$this->dir.'/config.local.php';
        file_put_contents($file, <<<'LOCAL'
<?php
$sot_db_host='local-db'; $sot_db_user_name='local-user'; $sot_base_url='https://local.example/farm';
$app_config=['APP_TIMEZONE'=>'Asia/Tokyo','APP_DEBUG'=>true,'GIFT_RATE_LIMIT'=>3];
LOCAL);
        $env=getenv();
        foreach (['DB_HOST','DB_USER','BASE_URL','APP_TIMEZONE','APP_DEBUG','GIFT_RATE_LIMIT','GIFT_RATE_WINDOW_SECONDS'] as $key) unset($env[$key]);
        $env['DB_NAME']='kolhoz_test'; $env['DB_HOST']='env-db'; $env['GIFT_RATE_WINDOW_SECONDS']='120';
        $proc=proc_open([PHP_BINARY,__DIR__.'/../Support/config/probe.php',$file],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env);
        self::assertIsResource($proc); $output=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($proc),$error);
        $row=json_decode($output,true,512,JSON_THROW_ON_ERROR);
        self::assertSame('Asia/Tokyo',$row['timezone']); self::assertSame(PHP_SESSION_NONE,$row['session']);
        self::assertSame('env-db',$row['db_host']); self::assertSame('local-user',$row['db_user']);
        self::assertSame('https://local.example/farm',$row['base_url']); self::assertTrue($row['debug']);
        self::assertSame(3,$row['gift_limit']); self::assertSame(120,$row['gift_window']);
    }



    public function testLoginThrottleUsesConfiguredLimits(): void
    {
        $file=$this->dir.'/config.local.php';
        file_put_contents($file, "<?php ".'$app_config'."=['LOGIN_WINDOW'=>10,'LOGIN_MAX_PER_NICK'=>2];");
        $env=getenv();
        foreach (['LOGIN_WINDOW','LOGIN_MAX_PER_NICK'] as $key) unset($env[$key]);
        $env['DB_NAME']='kolhoz_test';
        $proc=proc_open([PHP_BINARY,__DIR__.'/../Support/config/login_probe.php',$file],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env);
        self::assertIsResource($proc); $output=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); self::assertSame(0,proc_close($proc),$error);
        self::assertSame([false,true,false],json_decode($output,true,512,JSON_THROW_ON_ERROR));
    }

}
