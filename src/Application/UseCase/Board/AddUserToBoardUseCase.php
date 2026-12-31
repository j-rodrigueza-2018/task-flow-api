<?php

declare(strict_types=1);

namespace App\Application\UseCase\Board;

use App\Domain\Entity\BoardUser;
use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\UserRepository;
use DateTimeImmutable;

final class AddUserToBoardUseCase
{
    public function __construct(
        private readonly BoardRepository $board_repository,
        private readonly BoardUserRepository $board_user_repository,
        private readonly UserRepository $user_repository
    ) {}

    public function execute(string $board_id, string $user_id, BoardRole $board_role, string $requester_id): BoardUser
    {
        if (empty($board_id)) {
            throw new ValidationException('The board_id cannot be empty.');
        }

        if (empty($user_id)) {
            throw new ValidationException('The user_id cannot be empty.');
        }

        if (empty($requester_id)) {
            throw new ValidationException('The requester_id cannot be empty.');
        }
        
        $board = $this->board_repository->findById($board_id);
        if (!$board) {
            throw new NotFoundException('Board not found.');
        }

        $requester_user = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
        if (!$requester_user) {
            throw new ForbiddenException('Requester does not belong to this board.');
        }

        if (!in_array($requester_user->getRole(), [BoardRole::OWNER, BoardRole::ADMIN], true)) {
            throw new ForbiddenException('Requester does not have permission to add users to this board.');
        }

        if (!$requester_user->getRole()->canManageMember($board_role)) {
            throw new ForbiddenException('Requester does not have permission to assign this role.');
        }

        if (!$this->user_repository->findById($user_id)) {
            throw new NotFoundException('User not found.');
        }

        $existing_member = $this->board_user_repository->findByBoardAndUser($board_id, $user_id);
        if ($existing_member) {
            throw new ConflictException('The user is already a member of this board.');
        }

        $board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $user_id,
            role: $board_role,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_user_repository->save($board_user);

        return $board_user;
    }
}
