<?php

final class ChangePlantDisplayTest extends HttpTestCase
{
    public function testCatalogUsesPlantingLaboratoryValues(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        foreach (['kolhoz_lab_o' => 2, 'kolhoz_lab_t' => 10] as $table => $bonus) {
            $this->dbExec("DELETE FROM `$table` WHERE id_user='3'");
            $this->dbExec("INSERT INTO `$table` (id_user, `5`, `9`) VALUES ('3', '0', '$bonus')");
        }
        $this->loginAs('t_mid');
        $response=$this->get('?myfarm&change_plant', false);
        self::assertSame(200, $response['code']);
        self::assertMatchesRegularExpression('~Мята.*?Время созревания:\s*<span class=\'title\'>2 ч\. 20 м\. </span>.*?Доход:.*?<span>42</span>.*?Опыт:.*?<span>33\s*</span>~su', $response['body']);
    }
    public function testChoicePagesShowMaterialAndTokenForEveryFamily(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['level'=>99, 'sv'=>0, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
        foreach ([['myfarm','change_plant','Магазин семян'], ['mycellar','change_plant2','Рецепты'], ['f_myfarm','change_plant','Магазин мальков']] as [$route,$action,$title]) {
            $response=$this->get('?'.$route.'&'.$action, false);
            self::assertSame(200, $response['code']);
            self::assertStringContainsString($title, $response['body']);
            self::assertMatchesRegularExpression('~\?'.$route.'&'.$action.'&select=\d+&t=[a-f0-9]{64}&once=[a-f0-9]{64}~', $response['body']);
        }
    }
}
