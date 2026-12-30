<?php

declare(strict_types=1);

namespace Tests\Integration\Application\UseCase\Board;

use App\Application\UseCase\Board\DeleteUserFromBoardUseCase;
use App\Domain\Enum\BoardRole;
use App\Infrastructure\Persistence\PostgresBoardRepository;
use App\Infrastructure\Persistence\PostgresBoardUserRepository;
use App\Infrastructure\Persistence\PostgresTaskUserRepository;
use Tests\Integration\IntegrationTestCase;

final class DeleteUserFromBoardUseCaseTest extends IntegrationTestCase
{
    public function testItOnlyRemovesTheAssignmentsOfTheUserInThatBoard(): void
    {
        $owner = $this->createUser();
        $member = $this->createUser();

        $board = $this->createBoard();
        $this->addMember($board, $owner, BoardRole::OWNER);
        $this->addMember($board, $member);
        $task = $this->createTask($board);
        $this->assignTask($task, $owner);
        $this->assignTask($task, $member);

        $other_board = $this->createBoard();
        $this->addMember($other_board, $member);
        $other_task = $this->createTask($other_board);
        $this->assignTask($other_task, $member);

        $board_user_repository = new PostgresBoardUserRepository($this->pdo);
        $task_user_repository = new PostgresTaskUserRepository($this->pdo);

        new DeleteUserFromBoardUseCase(
            new PostgresBoardRepository($this->pdo),
            $board_user_repository,
            $task_user_repository,
            $this->pdo
        )
            ->execute($board->getId(), $member->getId(), $owner->getId());

        $this->assertNull($board_user_repository->findByBoardAndUser($board->getId(), $member->getId()));
        $this->assertNull($task_user_repository->findByTaskAndUser($task->getId(), $member->getId()));
        $this->assertNotNull($task_user_repository->findByTaskAndUser($task->getId(), $owner->getId()));
        $this->assertNotNull($task_user_repository->findByTaskAndUser($other_task->getId(), $member->getId()));
    }
}
