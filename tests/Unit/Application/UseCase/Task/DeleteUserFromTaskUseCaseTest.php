<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Task;

use App\Application\UseCase\Task\DeleteUserFromTaskUseCase;
use App\Domain\Entity\BoardUser;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskUser;
use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;
use App\Domain\Repository\TaskUserRepository;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeleteUserFromTaskUseCaseTest extends TestCase
{
    private TaskRepository&MockObject $task_repository_mock;
    private TaskUserRepository&MockObject $task_user_repository_mock;
    private BoardUserRepository&MockObject $board_user_repository_mock;
    private DeleteUserFromTaskUseCase $use_case;

    #[Override]
    protected function setUp(): void
    {
        $this->task_repository_mock = $this->createMock(TaskRepository::class);
        $this->task_user_repository_mock = $this->createMock(TaskUserRepository::class);
        $this->board_user_repository_mock = $this->createMock(BoardUserRepository::class);

        $this->use_case = new DeleteUserFromTaskUseCase(
            task_repository: $this->task_repository_mock,
            task_user_repository: $this->task_user_repository_mock,
            board_user_repository: $this->board_user_repository_mock
        );
    }

    public function testItThrowsExceptionIfTaskIdIsEmpty(): void
    {
        $this->task_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskAndUser');

        try {
            $this->use_case->execute('', uuid_create(UUID_TYPE_RANDOM), uuid_create(UUID_TYPE_RANDOM));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The task_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfUserIdIsEmpty(): void
    {
        $this->task_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskAndUser');

        try {
            $this->use_case->execute(uuid_create(UUID_TYPE_RANDOM), '', uuid_create(UUID_TYPE_RANDOM));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The user_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterIdIsEmpty(): void
    {
        $this->task_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskAndUser');

        try {
            $this->use_case->execute(uuid_create(UUID_TYPE_RANDOM), uuid_create(UUID_TYPE_RANDOM), '');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The requester_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfTaskDoesNotExist(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn(null);

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');
        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskAndUser');

        try {
            $this->use_case->execute($task_id, $user_id, $requester_id);
            $this->fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $exception) {
            $this->assertEquals('Task not found.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterIsNotBoardMember(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Test Task',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($dummy_task->getBoardId(), $requester_id)
            ->willReturn(null);

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskAndUser');

        try {
            $this->use_case->execute($task_id, $user_id, $requester_id);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('You do not have permission to remove users from this task.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterIsViewer(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $now = new DateTimeImmutable();

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn(new Task($task_id, 'Test Task', null, Task::STATUS_PENDING, $board_id, $now, $now));

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($board_id, $requester_id)
            ->willReturn(new BoardUser(uuid_create(UUID_TYPE_RANDOM), $board_id, $requester_id, BoardRole::VIEWER, $now, $now));

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('delete');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessageIs('You do not have permission to remove users from this task.');

        $this->use_case->execute($task_id, uuid_create(UUID_TYPE_RANDOM), $requester_id);
    }

    public function testItThrowsExceptionIfUserIsNotRelatedToTask(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Test Task',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $dummy_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($dummy_task->getBoardId(), $requester_id)
            ->willReturn($dummy_board_user);

        $this->task_user_repository_mock
            ->expects($this->once())
            ->method('findByTaskAndUser')
            ->with($task_id, $user_id)
            ->willReturn(null);

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('delete');

        try {
            $this->use_case->execute($task_id, $user_id, $requester_id);
            $this->fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $exception) {
            $this->assertEquals('The user is not related to this task.', $exception->getMessage());
        }
    }

    public function testItDeletesUserFromTaskSuccessfully(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $user_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Test Task',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $dummy_board_user = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $dummy_task_user = new TaskUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            task_id: $task_id,
            user_id: $user_id,
            created_at: new DateTimeImmutable(),
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardAndUser')
            ->with($dummy_task->getBoardId(), $requester_id)
            ->willReturn($dummy_board_user);

        $this->task_user_repository_mock
            ->expects($this->once())
            ->method('findByTaskAndUser')
            ->with($task_id, $user_id)
            ->willReturn($dummy_task_user);

        $this->task_user_repository_mock
            ->expects($this->once())
            ->method('delete')
            ->with($task_id, $user_id);

        $this->use_case->execute($task_id, $user_id, $requester_id);

        $this->assertTrue(true);
    }
}
