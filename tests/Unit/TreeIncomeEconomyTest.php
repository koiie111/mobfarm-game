<?php
final class TreeIncomeEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function collect(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/income/tree.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testSingleAndAllPreservePartialTimeAndTax(): void
    {
        $this->assertSame(['190','100','1010','3600','10800','1'],$this->collect('single'));
        $this->assertSame(['190','100','1010','3600','10800','0'],$this->collect('all'));
        $this->assertSame(['214.75','126','1012','3600','10800','1'],$this->collect('single_fraction'));
        $this->assertSame(['214.75','126','1012','3600','10800','0'],$this->collect('all_fraction'));
    }
    public function testTimeTaxOrJournalFailureRollsBack(): void
    {
        foreach (['single_timefail','all_timefail','single_taxfail','all_taxfail','single_logfail'] as $mode) {
            $this->assertSame(['100','0','1000','18000','10800','0'],$this->collect($mode),$mode);
        }
    }
}
