<?php

final class FishCatalogSafetyTest extends HttpTestCase
{
    public function testCatalogIgnoresUnexpectedIncludeParameter(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_fish');
        $response = $this->get('?help=fishs&dasds=1');
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Справочник рыб', $response['body']);
        self::assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_fish'));
    }
}
