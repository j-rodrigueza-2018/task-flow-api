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
     * Checks whether this role can edit the board details.
     *
     * @return bool
     */
    public function canEditBoard(): bool
    {
        return $this === self::OWNER || $this === self::ADMIN;
    }

    /**
     * Checks whether this role can create, update, delete and assign tasks.
     *
     * @return bool
     */
    public function canManageTasks(): bool
    {
        return $this !== self::VIEWER;
    }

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
