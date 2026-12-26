<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum BoardRole: string
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case MEMBER = 'member';
    case VIEWER = 'viewer';

    /**
     * Checks whether this role can manage members that hold the given role.
     *
     * @param BoardRole $target The role of the member being managed.
     *
     * @return bool
     */
    public function canManageMember(BoardRole $target): bool
    {
        return match ($this) {
            self::OWNER => $target !== self::OWNER,
            self::ADMIN => $target === self::MEMBER || $target === self::VIEWER,
            self::MEMBER, self::VIEWER => false,
        };
    }
}
