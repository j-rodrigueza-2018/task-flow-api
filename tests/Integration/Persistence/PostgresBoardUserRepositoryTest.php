<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence;

use App\Infrastructure\Persistence\PostgresBoardRepository;
use App\Infrastructure\Persistence\PostgresBoardUserRepository;
use Override;
use Tests\Integration\IntegrationTestCase;

final class PostgresBoardUserRepositoryTest extends IntegrationTestCase
{
    private PostgresBoardUserRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PostgresBoardUserRepository($this->pdo);
    }

    public function testItFindsTheMembersOfAnActiveBoard(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);

        $member = $this->repository->findByBoardAndUser($board->getId(), $user->getId());
        $members = $this->repository->findByBoardId($board->getId());

        $this->assertSame($user->getId(), $member->getUserId());
        $this->assertCount(1, $members);
        $this->assertSame($member->getId(), $members[0]->getId());
    }

    public function testItDoesNotFindTheMembersOfADeletedBoard(): void
    {
        $user = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $user);

        $board->delete();
        new PostgresBoardRepository($this->pdo)->delete($board);

        $this->assertNull($this->repository->findByBoardAndUser($board->getId(), $user->getId()));
        $this->assertSame([], $this->repository->findByBoardId($board->getId()));
    }
}
