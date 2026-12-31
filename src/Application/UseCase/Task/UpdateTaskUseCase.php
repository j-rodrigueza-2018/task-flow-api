<?php

declare(strict_types=1);

namespace App\Application\UseCase\Task;

use App\Domain\Entity\Task;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;
use App\Domain\Repository\TaskUserRepository;
use PDO;
use Throwable;

final class UpdateTaskUseCase
{
    public function __construct(
        private readonly TaskRepository $task_repository,
        private readonly BoardRepository $board_repository,
        private readonly BoardUserRepository $board_user_repository,
        private readonly TaskUserRepository $task_user_repository,
        private readonly PDO $pdo
    ) {}

    public function execute(
        string $task_id,
        string $requester_id,
        ?string $title,
        ?string $description,
        ?string $status,
        ?string $board_id
    ): Task {
        if (empty($task_id)) {
            throw new ValidationException('The task_id cannot be empty.');
        }

        if (empty($requester_id)) {
            throw new ValidationException('The requester_id cannot be empty.');
        }

        $task = $this->task_repository->findById($task_id);
        if (!$task) {
            throw new NotFoundException('Task not found.');
        }

        $source_member = $this->board_user_repository->findByBoardAndUser($task->getBoardId(), $requester_id);
        if (!$source_member || !$source_member->getRole()->canManageTasks()) {
            throw new ForbiddenException('User does not have permission to update this task.');
        }

        $is_moving_board = $board_id !== null && $board_id !== $task->getBoardId();
        if ($is_moving_board) {
            $target_board = $this->board_repository->findById($board_id);
            if (!$target_board) {
                throw new NotFoundException('Target board not found.');
            }

            $target_member = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
            if (!$target_member || !$target_member->getRole()->canManageTasks()) {
                throw new ForbiddenException('User does not have permission to move tasks to the target board.');
            }
        }

        if ($title !== null) {
            $task->updateTitle($title);
        }

        if ($description !== null) {
            $task->updateDescription($description);
        }

        if ($status !== null) {
            $task->updateStatus($status);
        }

        if ($is_moving_board) {
            $this->pdo->beginTransaction();
            try {
                $task->moveToBoard($board_id);
                $this->unassignUsersNotInBoard($task_id, $board_id);
                $this->task_repository->save($task);
                $this->pdo->commit();
            } catch (Throwable $exception) {
                $this->pdo->rollBack();
                throw $exception;
            }
        } else {
            if ($title !== null || $description !== null || $status !== null) {
                $this->task_repository->save($task);
            }
        }

        return $task;
    }

    /**
     * Unassigns users from a task if they are not members of the target board.
     *
     * @param string $task_id The ID of the task being moved.
     * @param string $target_board_id The ID of the target board.
     *
     * @return void
     */
    private function unassignUsersNotInBoard(string $task_id, string $target_board_id): void
    {
        $target_board_users = $this->board_user_repository->findByBoardId($target_board_id);
        $allowed_user_ids = array_flip(
            array_map(fn($board_user) => $board_user->getUserId(), $target_board_users)
        );

        $task_users = $this->task_user_repository->findByTaskId($task_id);
        foreach ($task_users as $task_user) {
            if (!isset($allowed_user_ids[$task_user->getUserId()])) {
                $this->task_user_repository->delete($task_id, $task_user->getUserId());
            }
        }
    }
}
