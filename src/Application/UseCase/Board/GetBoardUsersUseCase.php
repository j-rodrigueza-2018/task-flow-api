<?php

declare(strict_types=1);

namespace App\Application\UseCase\Board;

use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;

final class GetBoardUsersUseCase
{
    public function __construct(
        private readonly BoardRepository $board_repository,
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

        $requester = $this->board_user_repository->findByBoardAndUser($board_id, $requester_id);
        if (!$requester) {
            throw new ForbiddenException('Requester does not have permission to access this board.');
        }
        
        return $this->board_user_repository->findByBoardId($board_id);
    }
}
