<?php
final class WaterAuthorizationTest extends \PHPUnit\Framework\TestCase
{
    public function testCurrentRightsAndEffectsShareTransaction(): void
    {
        foreach (['farm','cellar','pond'] as $domain) foreach (['single','all'] as $kind) {
            $modes=['success','zero','changed_tech','empty','owner','denied','scope','missing','sql_ground','sql_rating','outer'];
            if ($domain!=='farm') $modes[]='level';
            if ($kind==='all') $modes[]='no_tech';
            else $modes[]='manual';
            if ($kind==='all' && $domain!=='pond') $modes[]='sql_counter';
            foreach ($modes as $mode) {
                $label="$domain $kind $mode";
                $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/water_authorization.php').' '.$domain.' '.$kind.' '.$mode;
                exec($cmd,$out,$status);
                self::assertSame(0,$status,$label);
                $row=json_decode(implode("\n",$out),true); $out=[];
                self::assertIsArray($row,$label);
                self::assertSame(1,$row['calls'],$label);
                self::assertSame(str_starts_with($mode,'sql_'),$row['error'],$label);
                $success=in_array($mode,['success','zero','manual'],true); $count=$kind==='single'?1:2;
                self::assertSame($success?1:0,$row['after']['claims'],$label);
                self::assertSame(!$success,$row['after']['available'],$label);
                self::assertSame('200.125000',$row['after']['money'],$label);
                self::assertSame($success?(1000+($mode==='zero'?0:2*$count)).'.000000':'1000.000000',$row['after']['rating'],$label);
                self::assertSame($success?$count:0,$row['after']['watered'],$label);
                self::assertSame($success && $kind==='all' && $domain!=='pond'?20+$count:20,$row['after']['counter'],$label);
                self::assertSame($success?1:0,$row['after']['markers'],$label);
                self::assertTrue($row['after']['untouched'],$label);
                self::assertTrue($row['after']['correct'],$label);
                if (!$success) self::assertTrue($row['after']['unchanged'],$label);
                if (!$row['error']) self::assertSame($success || $mode==='outer',$row['result'][0],$label);
                self::assertSame(!$success,$row['retry'][0],$label);
                self::assertSame($success?409:200,$row['retryStatus'],$label);
                self::assertSame([false,0],$row['replay'],$label);
                self::assertSame(409,$row['replayStatus'],$label);
            }
        }
    }
}
