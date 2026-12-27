<?php

use PHPUnit\Framework\TestCase;

final class ChromeCompatibilityTest extends TestCase
{
    public function testEmptyLoggingAndPropertyLabelsKeepTheirContract(): void
    {
        require_once __DIR__ . '/../../inc/chrome.php';
        self::assertNull(ChromePhp::log());
        self::assertNull(ChromePhp::warn());
        self::assertNull(ChromePhp::error());
        self::assertNull(ChromePhp::info());
        $logger=(new ReflectionClass(ChromePhp::class))->newInstanceWithoutConstructor();
        $format=new ReflectionMethod(ChromePhp::class, '_getPropertyKey');
        foreach (['visible'=>'public visible','restricted'=>'protected restricted','hidden'=>'private hidden'] as $field=>$expected) {
            self::assertSame($expected,$format->invoke($logger,new ReflectionProperty(ChromePropertyFixture::class,$field)));
        }
    }

    public function testEncodingPreservesJsonAndHandlesInvalidUtf8WithoutDeprecation(): void
    {
        require_once __DIR__ . '/../../inc/chrome.php';
        $logger=(new ReflectionClass(ChromePhp::class))->newInstanceWithoutConstructor();
        $encode=new ReflectionMethod(ChromePhp::class, '_encode');
        $samples=[['text' => 'Привет ☀', 'quote' => '"\\'], ['bad' => "\xFF"]];
        $errors=[];
        set_error_handler(static function (int $severity, string $message) use (&$errors): bool {
            if (($severity & E_DEPRECATED)!==0) $errors[]=$message;
            return true;
        }, E_DEPRECATED);
        try {
            foreach ($samples as $sample) {
                $this->assertSame(base64_encode((string)json_encode($sample)), $encode->invoke($logger, $sample));
            }
        } finally {
            restore_error_handler();
        }
        $this->assertSame([], $errors);
    }
}

final class ChromePropertyFixture
{
    public int $visible = 0;
    protected int $restricted = 0;
    private int $hidden = 0;
}
