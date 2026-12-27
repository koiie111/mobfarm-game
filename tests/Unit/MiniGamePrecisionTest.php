<?php
final class MiniGamePrecisionTest extends \PHPUnit\Framework\TestCase
{
    private function play(string $script, string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/minigame/'.$script.'.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return array_values($row);
    }
    public function testLargeFractionalBalancesAndAmmo(): void
    {
        foreach (['maze','rib','vegetable'] as $script) {
            $this->assertSame(['1'.str_repeat('0',38).'5.5','4'],$this->play($script,'wide_win'));
            $this->assertSame([str_repeat('9',39).'.5','4'],$this->play($script,'wide_loss'));
            $this->assertSame(['1'.str_repeat('0',39).'.5','4'],$this->play($script,'wide_jam'));
            $this->assertSame(['1'.str_repeat('0',39).'.5','1'.str_repeat('0',39).'6'],$this->play($script,'wide_ammo'));
            $this->assertSame([str_repeat('9',59).'.5','5'],$this->play($script,'overflow'));
            $cost=['maze'=>1,'rib'=>15,'vegetable'=>25][$script];
            $ammo=['maze'=>'1'.str_repeat('0',39).'8','rib'=>'1'.str_repeat('0',38).'22','vegetable'=>'1'.str_repeat('0',37).'107'][$script];
            $rubies=$cost===1 ? str_repeat('9',39).'.5' : str_repeat('9',37).($cost===15?'85':'75').'.5';
            $this->assertSame([$rubies,$ammo],$this->play($script,'wide_buy'));

        }
    }
}
