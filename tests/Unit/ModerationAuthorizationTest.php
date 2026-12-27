<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/authorization.php';

// SEC-08.02: единые правила модерации для форума, чата и клуба.
final class ModerationAuthorizationTest extends TestCase
{
    public function testChatAndForumRequireStaffStatus(): void
    {
        foreach ([0 => false, 1 => true, 2 => true, 3 => true] as $status => $expected) {
            $user = ['status' => $status, 'dostup' => 0];
            $this->assertSame($expected, can_moderate_chat($user));
            $this->assertSame($expected, can_moderate_forum($user));
        }
    }

    public function testClubRequiresMembershipInTargetCollective(): void
    {
        $own = ['id' => 1];
        $target = ['id' => 1];
        foreach ([1 => true, 2 => true, 3 => true, 4 => false] as $status => $expected) {
            $this->assertSame($expected, can_moderate_club($own, $target, ['status' => $status]));
            $this->assertSame($expected && $status <= 2, can_moderate_club($own, $target, ['status' => $status], 2));
        }
        $this->assertFalse(can_moderate_club($own, ['id' => 2], ['status' => 1]));
        $this->assertFalse(can_moderate_club($own, $target, null));
    }
}
