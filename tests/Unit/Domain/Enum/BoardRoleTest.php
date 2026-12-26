<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Enum;

use App\Domain\Enum\BoardRole;
use PHPUnit\Framework\TestCase;

final class BoardRoleTest extends TestCase
{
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
