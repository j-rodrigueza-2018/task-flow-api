<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence;

use App\Infrastructure\Persistence\PostgresBoardRepository;
use App\Infrastructure\Persistence\PostgresTaskRepository;
use Override;
use Tests\Integration\IntegrationTestCase;

final class PostgresTaskRepositoryTest extends IntegrationTestCase
{
    private PostgresTaskRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PostgresTaskRepository($this->pdo);
    }

    public function testItOnlyFindsTasksAssignedToTheUser(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);
        $assigned_task = $this->createTask($board);
        $this->createTask($board);
        $this->assignTask($assigned_task, $user);

        $tasks = $this->repository->findByUserId($user->getId());

        $this->assertCount(1, $tasks);
        $this->assertSame($assigned_task->getId(), $tasks[0]->getId());
    }

    public function testItDoesNotFindUserTasksInDeletedBoards(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);
        $this->assignTask($this->createTask($board), $user);

        $board->delete();
        new PostgresBoardRepository($this->pdo)->delete($board);

        $this->assertSame([], $this->repository->findByUserId($user->getId()));
    }

    public function testItDoesNotFindDeletedTasks(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);
        $task = $this->createTask($board);
        $this->assignTask($task, $user);

        $task->delete();
        $this->repository->delete($task);

        $this->assertNull($this->repository->findById($task->getId()));
        $this->assertSame([], $this->repository->findByUserId($user->getId()));
        $this->assertSame([], $this->repository->findByBoardId($board->getId()));
    }
}
