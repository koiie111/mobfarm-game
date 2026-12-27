<?php
declare(strict_types=1);

require_once __DIR__.'/action_token.php';

/** Блокировки для действий совета берутся внутри транзакции в том же порядке, что и для кассы. */
function collective_council_authorize(int $uid, int $ctid, string $action, mixed $token, bool $chairman): bool
{
    if (db_val('SELECT id FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]) === null) return false;
    if (db_val('SELECT id FROM kolhoz_collective WHERE id = ? FOR UPDATE', [$ctid]) === null) return false;
    $status = db_val('SELECT status FROM kolhoz_collective_user WHERE id_user = ? AND id_collective = ? LIMIT 1 FOR UPDATE', [$uid, $ctid]);
    if ($status === null || ((int)$status === 1) !== $chairman) return false;
    return action_token_consume_tx($uid, "council:$ctid:$action", $token);
}
