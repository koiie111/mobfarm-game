<?php
require_once __DIR__ . '/../../inc/lib/flash.php';

final class FlashTest extends \PHPUnit\Framework\TestCase
{
    public function testLastMessageOfEachKindIsRenderedOnce(): void
    {
        $session=[]; $rendered=[];
        flash_add($session,'rating',1);
        flash_add($session,'rating',2);
        flash_add($session,'harvest',3);
        $render=static function ($value) use (&$rendered): void { $rendered[]=$value; };
        flash_render($session,'rating',$render);
        flash_render($session,'rating',$render);
        self::assertSame([2],$rendered);
        self::assertSame(['harvest'=>3],$session);
    }

    public function testNullIsNotRenderedAndFailedRenderDoesNotConsumeMessage(): void
    {
        $session=['rating'=>null, 'harvest'=>5];
        flash_render($session,'rating',static function (): void { self::fail('null не выводится'); });
        try { flash_render($session,'harvest',static function (): void { throw new RuntimeException('ошибка'); }); }
        catch (RuntimeException $e) { self::assertSame('ошибка',$e->getMessage()); }
        self::assertSame(['rating'=>null,'harvest'=>5],$session);
    }
}
