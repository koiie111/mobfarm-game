<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../docker/profile-shape.php';

final class ProfileShapeTest extends TestCase
{
    public function testSqlValuesAndUnknownIdentifiersNeverAppear(): void
    {
        $names=array_fill_keys(['kolhoz_user','nick','id'],true);
        $shape=profileShape("SELECT `nick` FROM `kolhoz_user` WHERE `id`=42 AND `nick`='Личный\\'текст' /* private marker */", $names);
        self::assertStringContainsString('SELECT `nick` FROM `kolhoz_user` WHERE `id` = ?', $shape);
        foreach (['42','Личный','текст','private','marker'] as $value) self::assertStringNotContainsString($value,$shape);
        self::assertStringNotContainsString('private_value',profileShape('SELECT private_value FROM kolhoz_user',$names));
    }
}
