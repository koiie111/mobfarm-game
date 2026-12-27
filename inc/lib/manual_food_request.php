<?php
declare(strict_types=1);

require_once __DIR__.'/action_token.php';

/** @param callable():array{mixed,bool,2?:bool} $feed
 *  @return array{mixed,bool}|false
 */
function manual_food_request(int $uid, string $scope, mixed $token, callable $feed): array|false
{
    $result=false;
    $done=db_tx(static function () use ($uid, $scope, $token, $feed, &$result): bool {
        if (!db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid])) return false;
        if (!action_token_consume_tx($uid, $scope, $token)) return false;
        $result=$feed();
        return $result[2] ?? true;
    });
    if ($done) return [$result[0],$result[1]];
    return is_array($result) ? [$result[0],$result[1]] : false;
}
