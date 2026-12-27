<?php
declare(strict_types=1);

// Административные права требуют одновременно роль и явный доступ.
/**
 * @param array<string, mixed> $user
 */
function is_admin(array $user): bool
{
    return (int)($user['status'] ?? 0) === 3 && (int)($user['dostup'] ?? 0) === 1;
}

function require_admin(): void
{
    global $ku;

    if (!isset($ku) || !is_admin($ku)) {
        http_response_code(403);
        exit('Доступ запрещён');
    }
}

/**
 * @param array<string, mixed> $user
 */
function can_moderate_chat(array $user): bool
{
    return (int)($user['status'] ?? 0) > 0;
}

/**
 * @param array<string, mixed> $user
 */
function can_moderate_forum(array $user): bool
{
    return (int)($user['status'] ?? 0) > 0;
}

/**
 * @param array<string, mixed>|null $ownCollective
 * @param array<string, mixed>|null $targetCollective
 * @param array<string, mixed>|null $membership
 */
function can_moderate_club(?array $ownCollective, ?array $targetCollective, ?array $membership, int $maxStatus = 3): bool
{
    return $ownCollective !== null
        && $targetCollective !== null
        && $membership !== null
        && (int)($ownCollective['id'] ?? 0) > 0
        && (int)$ownCollective['id'] === (int)($targetCollective['id'] ?? 0)
        && (int)($membership['status'] ?? PHP_INT_MAX) <= $maxStatus;
}
