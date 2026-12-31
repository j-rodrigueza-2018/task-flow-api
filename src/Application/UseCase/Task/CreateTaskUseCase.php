<?php

declare(strict_types=1);

namespace App\Application\UseCase\Task;

use App\Domain\Entity\Task;
use App\Domain\Entity\TaskUser;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;
use App\Domain\Repository\TaskUserRepository;
use DateTimeImmutable;
use PDO;
use Throwable;

final class CreateTaskUseCase
{
    public function __construct(
        private readonly BoardRepository $board_repository,
        private readonly TaskRepository $task_repository,
        private readonly TaskUserRepository $task_user_repository,
        private readonly BoardUserRepository $board_user_repository,
        private readonly PDO $pdo
    ) {}

    public function execute(string $user_id, string $board_id, string $title, ?string $description = null): Task
    {
        if (empty($board_id)) {
            throw new ValidationException('The board_id cannot be empty.');
        }

        if (!$this->board_repository->findById($board_id)) {
            throw new NotFoundException('Board not found.');
        }

        $board_user = $this->board_user_repository->findByBoardAndUser($board_id, $user_id);
        if (!$board_user || !$board_user->getRole()->canManageTasks()) {
            throw new ForbiddenException('User does not have permission to create tasks in this board.');
        }
        
        $task = new Task(
            id: uuid_create(UUID_TYPE_RANDOM),
            title: $title,
            description: $description,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->pdo->beginTransaction();
        try {
            $this->task_repository->save($task);

            $task_user = new TaskUser(
                id: uuid_create(UUID_TYPE_RANDOM),
                task_id: $task->getId(),
                user_id: $user_id,
                created_at: new DateTimeImmutable()
            );

            $this->task_user_repository->save($task_user);

            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        return $task;
    }
}
