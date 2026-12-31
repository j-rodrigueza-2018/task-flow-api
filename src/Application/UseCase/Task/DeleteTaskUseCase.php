<?php

declare(strict_types=1);

namespace App\Application\UseCase\Task;

use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;

final class DeleteTaskUseCase
{
    public function __construct(
        private readonly TaskRepository $task_repository,
        private readonly BoardUserRepository $board_user_repository
    ) {}

    public function execute(string $task_id, string $requester_id): void
    {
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

        $board_user = $this->board_user_repository->findByBoardAndUser($task->getBoardId(), $requester_id);
        if (!$board_user || !$board_user->getRole()->canManageTasks()) {
            throw new ForbiddenException('User does not have permission to delete this task.');
        }

        $task->delete();

        $this->task_repository->delete($task);
    }
}
