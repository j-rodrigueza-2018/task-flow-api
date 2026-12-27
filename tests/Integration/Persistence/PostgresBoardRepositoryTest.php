<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence;

use App\Infrastructure\Persistence\PostgresBoardRepository;
use Override;
use Tests\Integration\IntegrationTestCase;

final class PostgresBoardRepositoryTest extends IntegrationTestCase
{
    private PostgresBoardRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PostgresBoardRepository($this->pdo);
    }

    public function testItUpdatesAnExistingBoard(): void
    {
        $board = $this->createBoard();
        $board->updateName('Updated Board');
        $board->updateDescription('Updated description');

        $this->repository->save($board);

        $found = $this->repository->findById($board->getId());
        $this->assertSame('Updated Board', $found->getName());
        $this->assertSame('Updated description', $found->getDescription());
    }

    public function testItDoesNotFindDeletedBoards(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);

        $board->delete();
        $this->repository->delete($board);

        $this->assertNull($this->repository->findById($board->getId()));
        $this->assertSame([], $this->repository->findByUserId($user->getId()));
    }

    public function testItOnlyFindsBoardsTheUserBelongsTo(): void
    {
        $user = $this->createUser();
        $own_board = $this->createBoard();
        $this->addMember($own_board, $user);
        $this->addMember($this->createBoard(), $this->createUser());

        $boards = $this->repository->findByUserId($user->getId());

        $this->assertCount(1, $boards);
        $this->assertSame($own_board->getId(), $boards[0]->getId());
    }
}
