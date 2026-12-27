<?php
final class SoilAuthorizationTest extends \PHPUnit\Framework\TestCase
{
    public function testAuthorizationAndEffectsShareTransaction(): void
    {
        foreach (['farm','cellar'] as $domain) foreach (['single','all'] as $kind) {
            $count=$kind==='single'?1:2;
            foreach (['success','level','empty','low','sql','denied','scope','missing'] as $mode) {
                $label="$domain $kind $mode";
                $command=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/soil_authorization.php').' '.$domain.' '.$kind.' '.$mode;
                exec($command,$out,$status);
                self::assertSame(0,$status,$label);
                $row=json_decode(implode("\n",$out),true); $out=[];
                self::assertIsArray($row,$label);
                self::assertSame(1,$row['calls'],$label);
                self::assertSame($mode==='sql',$row['error'],$label);
                $success=$mode==='success';
                self::assertSame([
                    'claims'=>$success?1:0,'available'=>!$success,
                    'money'=>$success?(200-10*$count).'.000000':($mode==='low'?'1.125000':'200.000000'),
                    'rating'=>$success?(1000+2*$count).'.000000':'1000.000000',
                    'count'=>$success?$count:0,'agronom'=>$success?20+$count:20,
                ],$row['after'],$label);
                if ($mode==='low') self::assertSame([false,(string)(10*$count),0,($count===1?'8.875000':'18.875000')],$row['result'],$label);
                elseif ($mode!=='sql') self::assertSame($success,$row['result'][0],$label);
                self::assertSame(!$success,$row['retry'][0],$label);
                self::assertSame($success?409:200,$row['retryStatus'],$label);
                self::assertSame([false,'0',0,'0'],$row['replay'],$label);
                self::assertSame(409,$row['replayStatus'],$label);
            }
        }
    }
}
