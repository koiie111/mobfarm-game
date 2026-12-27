<?php
namespace HangarFuelTermsProbe {
    final class State { public static array $value=[]; public static bool $fail=false; }
    function db_val(string $sql,array $params=[]): mixed { return 1; }
    function db_row(string $sql,array $params=[]): ?array {
        if (str_contains($sql,'kolhoz_collective_user')) return ['status'=>State::$value['status']];
        if (str_contains($sql,'kolhoz_collective_heli')) return ['id'=>1,'heli'=>State::$value['model'],'gaz'=>State::$value['gas']];
        return ['id'=>1,'money'=>State::$value['money']];
    }
    function action_token_consume_tx(int $uid,string $scope,mixed $token): bool { State::$value['claimed']=true; return true; }
    function db_tx(callable $callback): mixed {
        $before=State::$value;
        try { $result=$callback(); } catch (\Throwable $e) { State::$value=$before; throw $e; }
        if ($result===false) State::$value=$before;
        return $result;
    }
    function ct_wallet_spend(int $ctid,string $currency,int $amount): bool { if (State::$value['money']<$amount) return false; State::$value['money']-=$amount; return true; }
    function ct_wallet_add(int $ctid,string $currency,int $amount): void { State::$value['money']+=$amount; }
    function db_exec(string $sql,array $params=[]): int { if (State::$fail) throw new \RuntimeException('synthetic failure'); State::$value['gas']=$params[0]; return 1; }
    $source=file_get_contents(__DIR__.'/../../../inc/lib/hangar_fuel.php');
    $source=str_replace(['<?php','declare(strict_types=1);'],'',$source);
    eval('namespace HangarFuelTermsProbe; '.$source);
    $out=[];
    foreach ([[1,100,1,false],[2,100,1,false],[3,100,1,false],[4,100,1,false],[1,300,1,false],[1,100,7,false],[1,100,1,true]] as [$model,$gas,$role,$fail]) {
        State::$value=['model'=>$model,'gas'=>$gas,'status'=>$role,'money'=>5000000,'claimed'=>false]; State::$fail=$fail;
        try { $result=hangar_fuel_refill(3,1,1,'valid'); } catch (\RuntimeException $e) { $result=['status'=>'exception']; }
        $out[]=[$result,State::$value];
    }
    echo json_encode($out,JSON_THROW_ON_ERROR);
}
