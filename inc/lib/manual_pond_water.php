<?php
declare(strict_types=1);
require_once __DIR__.'/manual_water.php';

/**
 * Аэрация использует прежние формулы вызывающего и не меняет счётчики фермы/погреба.
 * @param mixed $rat
 * @param mixed $interval
 * @param mixed $acceleration
 * @param (callable(): bool)|null $authorize
 * @return array{bool, mixed}
 */
function manual_pond_water(int $uid, ?int $groundId, int $time, $rat, $interval, $acceleration, ?callable $authorize=null, ?int $expectedIrregate=null): array
{
    return manual_water_apply($uid,'pond',$groundId,$time,$rat,$interval,$acceleration,$authorize,$expectedIrregate);
}
