<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../docker/profile-runtime.php';

final class ProfileRuntimeTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testActivationRequiresBothEnvironmentAndConfiguration(): void
    {
        $debug = getenv('DEBUG_PROFILE'); $database = getenv('DB_NAME');
        $previous = app_config_current();
        $enabled = new ReflectionProperty(ProfileRuntime::class, 'enabled');
        try {
            putenv('DEBUG_PROFILE=1'); putenv('DB_NAME=kolhoz_test');
            app_config_current(['DEBUG_PROFILE'=>true,'DB_NAME'=>'kolhoz']);
            ProfileRuntime::enable(); self::assertFalse($enabled->getValue());
            app_config_current(['DEBUG_PROFILE'=>false,'DB_NAME'=>'kolhoz_test']);
            ProfileRuntime::enable(); self::assertFalse($enabled->getValue());
            putenv('DEBUG_PROFILE=0');
            app_config_current(['DEBUG_PROFILE'=>true,'DB_NAME'=>'kolhoz_test']);
            ProfileRuntime::enable(); self::assertFalse($enabled->getValue());
            putenv('DEBUG_PROFILE=1');
            ProfileRuntime::begin('disabled');
            ProfileRuntime::query();
            ProfileRuntime::end('disabled');
            ProfileRuntime::enable(); self::assertTrue($enabled->getValue());
            ProfileRuntime::begin('bootstrap');
            ProfileRuntime::query();
            ProfileRuntime::end('bootstrap');
            $sections = (new ReflectionProperty(ProfileRuntime::class, 'sections'))->getValue();
            self::assertSame(['bootstrap'], array_keys($sections));
            self::assertSame(1, $sections['bootstrap']['queries']);
            self::assertGreaterThanOrEqual(0, $sections['bootstrap']['ms']);
        } finally {
            putenv($debug === false ? 'DEBUG_PROFILE' : 'DEBUG_PROFILE='.$debug);
            putenv($database === false ? 'DB_NAME' : 'DB_NAME='.$database);
            if ($previous !== null) app_config_current($previous);
        }
    }
}
