<?php

declare(strict_types=1);

namespace App\Application\UseCase\Board;

use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskUserRepository;
use PDO;
use Throwable;

final class DeleteUserFromBoardUseCase
{
    public function __construct(
        private readonly BoardRepository $board_repository,
        private readonly BoardUserRepository $board_user_repository,
        private readonly TaskUserRepository $task_user_repository,
        private readonly PDO $pdo
    ) {}

    public function execute(string $board_id, string $user_id, string $requester_id): void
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

        if (!$this->board_repository->findById($board_id)) {
            throw new NotFoundException('Board not found.');
        }

        // The requester is checked first, so that outsiders cannot find out who belongs to the board
        $requester_member = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
        if (!$requester_member) {
            throw new ForbiddenException('The requester is not a member of this board.');
        }

        if ($user_id === $requester_id) {
            if ($requester_member->getRole() === BoardRole::OWNER) {
                throw new ConflictException('An owner cannot leave the board. You must delete it instead.');
            }
        } else {
            if (!in_array($requester_member->getRole(), [BoardRole::OWNER, BoardRole::ADMIN], true)) {
                throw new ForbiddenException('Only owners and admins can remove other members from the board.');
            }

            $target_member = $this->board_user_repository->findByBoardAndUser($board_id, $user_id);
            if (!$target_member) {
                throw new NotFoundException('The user is not a member of this board.');
            }

            if ($target_member->getRole() === BoardRole::OWNER) {
                throw new ForbiddenException('An owner cannot be removed from the board.');
            }

            if (!$requester_member->getRole()->canManageMember($target_member->getRole())) {
                throw new ForbiddenException('Only owners can remove admins from the board.');
            }
        }

        $this->pdo->beginTransaction();
        try {
            $this->task_user_repository->deleteByBoardAndUser($board_id, $user_id);
            $this->board_user_repository->delete($board_id, $user_id);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }
}
