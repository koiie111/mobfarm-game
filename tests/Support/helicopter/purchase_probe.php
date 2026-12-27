<?php
namespace HelicopterPurchaseProbe {
    final class State { public static array $data=[]; public static bool $fail=false; }
    function db_val(string $sql,array $params=[]): mixed {
        if (str_contains($sql,'kolhoz_collective_user')) return State::$data['role']===1?1:null;
        return 3;
    }
    function db_row(string $sql,array $params=[]): ?array {
        if (str_contains($sql,'kolhoz_collective_heli')) {
            foreach (State::$data['slots'] as $id=>$slot) if ($slot['heli']===$params[1]) return ['id'=>$id];
            return null;
        }
        return ['id'=>1,'rubies'=>State::$data['rubies']];
    }
    function db_tx(callable $callback): mixed {
        $before=State::$data;
        try { $result=$callback(); } catch (\Throwable $e) { State::$data=$before; throw $e; }
        if ($result===false) State::$data=$before;
        return $result;
    }
    function ct_wallet_spend(int $ctid,string $currency,int $amount): bool {
        if (State::$data['rubies']<$amount) return false;
        State::$data['rubies']-=$amount; return true;
    }
    function ct_wallet_sync_snapshot(int $ctid,string $currency): void {}
    function db_exec(string $sql,array $params=[]): int {
        if (str_contains($sql,'SET `tehnika`')) { State::$data['tehnika']+=$params[0]; return 1; }
        if (State::$fail) throw new \RuntimeException('synthetic failure');
        if (str_contains($sql,"SET `heli` = '0'")) { State::$data['slots'][$params[0]]['heli']=0; return 1; }
        State::$data['slots'][$params[2]]=['heli'=>$params[0],'gaz'=>$params[1]]; return 1;
    }
    function claim(string $token): bool {
        if (isset(State::$data['claims'][$token])) { http_response_code(409); return false; }
        State::$data['claims'][$token]=true; return true;
    }
    $source=file_get_contents(__DIR__.'/../../../inc/lib/helicopter.php');
    $source=str_replace(['<?php','declare(strict_types=1);'],'',$source);
    eval('namespace HelicopterPurchaseProbe; '.$source);
    $empty=['role'=>1,'rubies'=>20000,'tehnika'=>0,'slots'=>[1=>['heli'=>0,'gaz'=>0],2=>['heli'=>0,'gaz'=>0]],'claims'=>[]];
    State::$data=$empty; http_response_code(200);
    $first=helicopter_purchase(1,1,false,3,static fn(): bool=>claim('a'));
    $second=helicopter_purchase(1,1,false,3,static fn(): bool=>claim('a'));
    $out=[[$first,$second,http_response_code(),State::$data]];
    State::$data=$empty; State::$fail=true; http_response_code(200);
    try { helicopter_purchase(1,1,false,3,static fn(): bool=>claim('b')); } catch (\RuntimeException $e) {}
    $out[]=State::$data;
    State::$data=$empty; State::$data['role']=7; State::$fail=false;
    $out[]=[helicopter_purchase(1,1,false,3,static fn(): bool=>claim('c')),State::$data];
    State::$data=['role'=>1,'rubies'=>20000,'tehnika'=>0,'slots'=>[1=>['heli'=>1,'gaz'=>250],2=>['heli'=>2,'gaz'=>250],3=>['heli'=>3,'gaz'=>500],4=>['heli'=>1,'gaz'=>250],5=>['heli'=>2,'gaz'=>250],6=>['heli'=>3,'gaz'=>500]],'claims'=>[]]; http_response_code(200);
    $exchange=helicopter_purchase(1,4,true,3,static fn(): bool=>claim('exchange'));
    $repeat=helicopter_purchase(1,4,true,3,static fn(): bool=>claim('exchange'));
    $out[]=[$exchange,$repeat,http_response_code(),State::$data];
    echo json_encode($out,JSON_THROW_ON_ERROR);
}
