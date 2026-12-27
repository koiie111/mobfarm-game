<?php
namespace HangarFuelProbe {
    final class State { public static int $money=1000000; public static int $gas=100; public static bool $claimed=false; }
    final class Stop extends \Exception {}
    function csrf_check(): void {}
    function db_querll(string $sql,array $params=[]): bool { return true; }
    function db_result(mixed $result,int $row=0): int { return 1; }
    function db_fetch_array(mixed $result): array { return ['id'=>1,'heli'=>'1','gaz'=>State::$gas]; }
    function db_val(string $sql,array $params=[]): mixed { return 1; }
    function db_row(string $sql,array $params=[]): ?array {
        if (str_contains($sql,'kolhoz_collective_user')) return ['status'=>1];
        if (str_contains($sql,'kolhoz_collective_heli')) return ['id'=>1,'heli'=>'1','gaz'=>State::$gas];
        return ['id'=>1,'money'=>State::$money];
    }
    function action_token_consume_tx(int $uid,string $scope,mixed $token): bool {
        if (State::$claimed) { http_response_code(409); return false; }
        State::$claimed=true; return true;
    }
    function db_tx(callable $callback): mixed {
        $before=[State::$money,State::$gas,State::$claimed];
        try { $result=$callback(); } catch (\Throwable $e) { [State::$money,State::$gas,State::$claimed]=$before; throw $e; }
        if ($result===false) [State::$money,State::$gas,State::$claimed]=$before;
        return $result;
    }
    function ct_wallet_spend(int $ctid,string $currency,int $amount): bool { State::$money-=$amount; return true; }
    function ct_wallet_add(int $ctid,string $currency,int $amount): void { State::$money+=$amount; }
    function ct_wallet_sync_snapshot(int $ctid,string $currency): void {}
    function no_money_ct(mixed $amount): void {}
    function db_exec(string $sql,array $params=[]): int { State::$gas=(int)$params[0]; return 1; }
    $source=file_get_contents(__DIR__.'/../../../inc/hangar.php');
    $marker="require_once __DIR__ . '/lib/helicopter_rent.php';";
    $source=substr($source,0,strpos($source,$marker));
    $source=str_replace(["require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/hangar_fuel.php';", "if (http_response_code() === 409) exit;"],['','','if (http_response_code() === 409) throw new Stop();'],$source);
    $helper=__DIR__.'/../../../inc/lib/hangar_fuel.php';
    if (is_file($helper)) { $helperSource=file_get_contents($helper); $helperSource=str_replace(['<?php','declare(strict_types=1);'],'',$helperSource); eval('namespace HangarFuelProbe; '.$helperSource); }
    $ct=['id'=>1]; $ku=['id'=>3]; $mcu=['status'=>1]; $_GET=['gaz'=>1,'ok'=>'','once'=>'valid'];
    $run=static function () use ($source,$ct,$ku,$mcu): void {
        $mc=['id'=>1,'money'=>State::$money];
        try { eval('namespace HangarFuelProbe; ?>'.$source); } catch (Stop $e) {}
    };
    ob_start(); $run(); State::$gas=240; $afterFirst=State::$money; $run(); ob_end_clean();
    echo json_encode(['first'=>$afterFirst,'money'=>State::$money,'gas'=>State::$gas,'status'=>http_response_code()],JSON_THROW_ON_ERROR);
}
