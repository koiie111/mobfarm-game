<?php

final class SessionCountersSchemaTest extends HttpTestCase
{
    public function testFormerNormalizedColumnsHaveNumericNonNullTypes(): void
    {
        $fields = ['house','board','brick','nail','voilok','pod','podarok','timepodarok','puly','pulym','cherv','drot','lab_m','lab_o','lab_t','gardener','garden_time','trofim','trofim_time','workman','workman_time','arena3','arena4','arena5','arena_win','arena2max','arena2time'];
        $rows = self::db()->query("SELECT COLUMN_NAME,DATA_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_all(MYSQLI_ASSOC);
        $columns = array_column($rows, null, 'COLUMN_NAME');
        foreach ($fields as $field) {
            self::assertContains($columns[$field]['DATA_TYPE'], ['int','bigint','decimal'], $field);
            self::assertSame('NO', $columns[$field]['IS_NULLABLE'], $field);
            self::assertMatchesRegularExpression('/^0+(?:\.0+)?$/D',(string)$columns[$field]['COLUMN_DEFAULT'],$field);
        }
    }

    public function testUnusedLegacyFieldsRemainUnchangedOnPageRequest(): void
    {
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['mypet_time'=>'']);
        self::db()->query('UPDATE kolhoz_user SET rating_pet=NULL WHERE id=3');
        self::assertSame(200, $this->get('?myfarm')['code']);
        $user = $this->user('t_mid');
        self::assertSame('', $user['mypet_time']);
        self::assertNull($user['rating_pet']);
    }
}
