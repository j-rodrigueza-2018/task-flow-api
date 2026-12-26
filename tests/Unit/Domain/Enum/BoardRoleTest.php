<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Enum;

use App\Domain\Enum\BoardRole;
use PHPUnit\Framework\TestCase;

final class BoardRoleTest extends TestCase
{
    public function testOnlyOwnersAndAdminsCanEditBoards(): void
    {
        $this->assertTrue(BoardRole::OWNER->canEditBoard());
        $this->assertTrue(BoardRole::ADMIN->canEditBoard());
        $this->assertFalse(BoardRole::MEMBER->canEditBoard());
        $this->assertFalse(BoardRole::VIEWER->canEditBoard());
    }

    public function testEveryoneExceptViewersCanManageTasks(): void
    {
        $this->assertTrue(BoardRole::OWNER->canManageTasks());
        $this->assertTrue(BoardRole::ADMIN->canManageTasks());
        $this->assertTrue(BoardRole::MEMBER->canManageTasks());
        $this->assertFalse(BoardRole::VIEWER->canManageTasks());
    }

    public function testItOnlyManagesMembersWithAllowedRoles(): void
    {
        $manageable_roles = [
            'owner' => [BoardRole::ADMIN, BoardRole::MEMBER, BoardRole::VIEWER],
            'admin' => [BoardRole::MEMBER, BoardRole::VIEWER],
            'member' => [],
            'viewer' => [],
        ];

        foreach (BoardRole::cases() as $role) {
            foreach (BoardRole::cases() as $target) {
                $this->assertSame(
                    in_array($target, $manageable_roles[$role->value], true),
                    $role->canManageMember($target),
                    "{$role->value} managing {$target->value}"
                );
            }
        }
    }
}
