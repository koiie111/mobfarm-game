<?php

declare(strict_types=1);

/**
 * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
 */
function profile_collective(int $userId): array
{
    $membership = db_row('SELECT `id`, `id_collective`, `status`, `rating`, `rating_week`, `rubies`, `money` FROM `kolhoz_collective_user` WHERE `id_user` = ? LIMIT 1', [$userId]);
    if ($membership === null || !isset($membership['id_collective'])) return [$membership, null];
    $collective = db_row('SELECT `id`, `name` FROM `kolhoz_collective` WHERE `id` = ? LIMIT 1', [(int)$membership['id_collective']]);
    return [$membership, $collective];
}
