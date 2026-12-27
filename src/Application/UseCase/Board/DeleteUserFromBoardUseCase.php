<?php

declare(strict_types=1);

namespace App\Application\UseCase\Board;

use App\Domain\Enum\BoardRole;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskUserRepository;
use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;

final class DeleteUserFromBoardUseCase
{
    public function __construct(
        private readonly BoardUserRepository $board_user_repository,
        private readonly TaskUserRepository $task_user_repository,
        private readonly PDO $pdo
    ) {}

    public function execute(string $board_id, string $user_id, string $requester_id): void
    {
        if (empty($board_id)) {
            throw new InvalidArgumentException('The board_id cannot be empty.');
        }

        if (empty($user_id)) {
            throw new InvalidArgumentException('The user_id cannot be empty.');
        }

        if (empty($requester_id)) {
            throw new InvalidArgumentException('The requester_id cannot be empty.');
        }

        $target_member = $this->board_user_repository->findByBoardAndUser($board_id, $user_id);
        if (!$target_member) {
            throw new InvalidArgumentException('The user is not a member of this board.');
        }

        if ($user_id === $requester_id) {
            if ($target_member->getRole() === BoardRole::OWNER) {
                throw new DomainException('An owner cannot leave the board. You must delete the board or transfer ownership.');
            }
        } else {
            $requester_member = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
            if (!$requester_member) {
                throw new InvalidArgumentException('The requester is not a member of this board.');
            }

            if (!in_array($requester_member->getRole(), [BoardRole::OWNER, BoardRole::ADMIN], true)) {
                throw new DomainException('Only owners and admins can remove other members from the board.');
            }

            if ($target_member->getRole() === BoardRole::OWNER) {
                throw new DomainException('An owner cannot be removed from the board.');
            }

            if (!$requester_member->getRole()->canManageMember($target_member->getRole())) {
                throw new DomainException('Only owners can remove admins from the board.');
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
