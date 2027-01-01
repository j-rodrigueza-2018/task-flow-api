<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Board;

use App\Application\UseCase\Board\AddUserToBoardUseCase;
use App\Domain\Entity\Board;
use App\Domain\Entity\BoardUser;
use App\Domain\Entity\User;
use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\UserRepository;
use App\Domain\ValueObject\Email;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AddUserToBoardUseCaseTest extends TestCase
{
    private BoardRepository&MockObject $board_repository_mock;
    private BoardUserRepository&MockObject $board_user_repository_mock;
    private AddUserToBoardUseCase $use_case;

    #[Override]
    protected function setUp(): void
    {
        $this->board_repository_mock = $this->createMock(BoardRepository::class);
        $this->board_user_repository_mock = $this->createMock(BoardUserRepository::class);

        $now = new DateTimeImmutable();
        $user = new User(uuid_create(UUID_TYPE_RANDOM), 'nickname', new Email('test@example.com'), 'password_hash', $now, $now);
        $this->use_case = new AddUserToBoardUseCase(
            $this->board_repository_mock,
            $this->board_user_repository_mock,
            $this->createConfiguredStub(UserRepository::class, ['findById' => $user])
        );
    }

    public function testItThrowsExceptionIfBoardIdIsEmpty(): void
    {
        $this->board_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        try {
            $this->use_case->execute('', uuid_create(UUID_TYPE_RANDOM), BoardRole::MEMBER, uuid_create(UUID_TYPE_RANDOM));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The board_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfUserIdIsEmpty(): void
    {
        $this->board_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        try {
            $this->use_case->execute(uuid_create(UUID_TYPE_RANDOM), '', BoardRole::MEMBER, uuid_create(UUID_TYPE_RANDOM));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The user_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterIdIsEmpty(): void
    {
        $this->board_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        try {
            $this->use_case->execute(uuid_create(UUID_TYPE_RANDOM), uuid_create(UUID_TYPE_RANDOM), BoardRole::MEMBER, '');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The requester_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfBoardIsNotFound(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn(null);

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        try {
            $this->use_case->execute($board_id, uuid_create(UUID_TYPE_RANDOM), BoardRole::MEMBER, $requester_id);
            $this->fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $exception) {
            $this->assertEquals('Board not found.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterDoesNotBelongToBoard(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_board = new Board(
            id: $board_id,
            name: 'Test Board',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn($dummy_board);

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($board_id, $requester_id)
            ->willReturn(null);

        try {
            $this->use_case->execute($board_id, uuid_create(UUID_TYPE_RANDOM), BoardRole::MEMBER, $requester_id);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('Requester does not belong to this board.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterDoesNotHavePermission(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_board = new Board(
            id: $board_id,
            name: 'Test Board',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn($dummy_board);

        $dummy_requester_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($board_id, $requester_id)
            ->willReturn($dummy_requester_board_user);

        try {
            $this->use_case->execute($board_id, uuid_create(UUID_TYPE_RANDOM), BoardRole::MEMBER, $requester_id);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('Requester does not have permission to add users to this board.', $exception->getMessage());
        }
    }

    public static function forbiddenRoleAssignments(): array
    {
        return [
            'owner assigns owner' => [BoardRole::OWNER, BoardRole::OWNER],
            'admin assigns owner' => [BoardRole::ADMIN, BoardRole::OWNER],
            'admin assigns admin' => [BoardRole::ADMIN, BoardRole::ADMIN],
        ];
    }

    #[DataProvider('forbiddenRoleAssignments')]
    public function testItThrowsExceptionIfRequesterCannotAssignTheRole(BoardRole $requester_role, BoardRole $assigned_role): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $now = new DateTimeImmutable();

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn(new Board($board_id, 'Test Board', null, $now, $now));

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($board_id, $requester_id)
            ->willReturn(new BoardUser(uuid_create(UUID_TYPE_RANDOM), $board_id, $requester_id, $requester_role, $now, $now));

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('save');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessageIs('Requester does not have permission to assign this role.');

        $this->use_case->execute($board_id, uuid_create(UUID_TYPE_RANDOM), $assigned_role, $requester_id);
    }

    public function testItThrowsExceptionIfUserIsAlreadyMember(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_board = new Board(
            id: $board_id,
            name: 'Test Board',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn($dummy_board);

        $dummy_requester_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::OWNER, // Rol con permisos
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $dummy_existing_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $user_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_user_repository_mock
            ->expects($this->exactly(2))
            ->method('findByBoardAndUser')
            ->willReturnCallback(function (string $b_id, string $u_id) use ($requester_id, $user_id, $dummy_requester_board_user, $dummy_existing_board_user) {
                return match ($u_id) {
                    $requester_id => $dummy_requester_board_user,
                    $user_id => $dummy_existing_board_user,
                    default => null,
                };
            });

        try {
            $this->use_case->execute($board_id, $user_id, BoardRole::MEMBER, $requester_id);
            $this->fail('Expected ConflictException was not thrown.');
        } catch (ConflictException $exception) {
            $this->assertEquals('The user is already a member of this board.', $exception->getMessage());
        }
    }

    public function testItAddsUserToBoardSuccessfully(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_board = new Board(
            id: $board_id,
            name: 'Test Board',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($board_id)
            ->willReturn($dummy_board);

        $dummy_requester_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::ADMIN,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->board_user_repository_mock
            ->expects($this->exactly(2))
            ->method('findByBoardAndUser')
            ->willReturnCallback(function (string $b_id, string $u_id) use ($requester_id, $user_id, $dummy_requester_board_user) {
                return match ($u_id) {
                    $requester_id => $dummy_requester_board_user,
                    $user_id => null,
                    default => null,
                };
            });

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('save')
            ->with(
                $this->callback(
                    function (BoardUser $board_user) use ($board_id, $user_id) {
                        return $board_user->getBoardId() === $board_id
                            && $board_user->getUserId() === $user_id
                            && $board_user->getRole() === BoardRole::MEMBER;
                    }
                )
            );

        $result = $this->use_case->execute($board_id, $user_id, BoardRole::MEMBER, $requester_id);

        $this->assertInstanceOf(BoardUser::class, $result);
        $this->assertEquals($board_id, $result->getBoardId());
        $this->assertEquals($user_id, $result->getUserId());
        $this->assertEquals(BoardRole::MEMBER, $result->getRole());
    }
}
