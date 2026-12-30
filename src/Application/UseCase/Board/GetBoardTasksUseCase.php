<?php

declare(strict_types=1);

namespace App\Application\UseCase\Board;

use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;

final class GetBoardTasksUseCase
{
    public function __construct(
        private readonly BoardRepository $board_repository,
        private readonly TaskRepository $task_repository,
        private readonly BoardUserRepository $board_user_repository
    ) {}

    public function execute(string $board_id, string $requester_id): array
    {
        if (empty($board_id)) {
            throw new ValidationException('The board_id cannot be empty.');
        }

        if (empty($requester_id)) {
            throw new ValidationException('The requester_id cannot be empty.');
        }

        if (!$this->board_repository->findById($board_id)) {
            throw new NotFoundException('Board not found.');
        }

        $board_user = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
        if (!$board_user) {
            throw new ForbiddenException('Requester does not have permission to access this board.');
        }

        return $this->task_repository->findByBoardId($board_id);
    }
}
