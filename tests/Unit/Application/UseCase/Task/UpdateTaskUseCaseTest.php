<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Task;

use App\Application\UseCase\Task\UpdateTaskUseCase;
use App\Domain\Entity\Board;
use App\Domain\Entity\BoardUser;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskUser;
use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;
use App\Domain\Repository\TaskUserRepository;
use DateTimeImmutable;
use Override;
use PDO;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class UpdateTaskUseCaseTest extends TestCase
{
    private TaskRepository&MockObject $task_repository_mock;
    private BoardRepository&MockObject $board_repository_mock;
    private BoardUserRepository&MockObject $board_user_repository_mock;
    private TaskUserRepository&MockObject $task_user_repository_mock;
    private PDO&MockObject $pdo_mock;
    private UpdateTaskUseCase $use_case;

    #[Override]
    protected function setUp(): void
    {
        $this->task_repository_mock = $this->createMock(TaskRepository::class);
        $this->board_repository_mock = $this->createMock(BoardRepository::class);
        $this->board_user_repository_mock = $this->createMock(BoardUserRepository::class);
        $this->task_user_repository_mock = $this->createMock(TaskUserRepository::class);
        $this->pdo_mock = $this->createMock(PDO::class);

        $this->use_case = new UpdateTaskUseCase(
            task_repository: $this->task_repository_mock,
            board_repository: $this->board_repository_mock,
            board_user_repository: $this->board_user_repository_mock,
            task_user_repository: $this->task_user_repository_mock,
            pdo: $this->pdo_mock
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

        try {
            $this->use_case->execute('', uuid_create(UUID_TYPE_RANDOM), 'Title', null, null, null);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The task_id cannot be empty.', $exception->getMessage());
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

        try {
            $this->use_case->execute(uuid_create(UUID_TYPE_RANDOM), '', 'Title', null, null, null);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The requester_id cannot be empty.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfTaskNotFound(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn(null);

        $this->board_user_repository_mock
            ->expects($this->never())
            ->method('findByBoardAndUser');

        try {
            $this->use_case->execute($task_id, $requester_id, 'Title', null, null, null);
            $this->fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $exception) {
            $this->assertEquals('Task not found.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfUserDoesNotHavePermission(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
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
            ->with($board_id, $requester_id)
            ->willReturn(null);

        $this->task_repository_mock
            ->expects($this->never())
            ->method('save');

        try {
            $this->use_case->execute($task_id, $requester_id, 'New Title', null, null, null);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('User does not have permission to update this task.', $exception->getMessage());
        }
    }

    public function testItUpdatesTaskSuccessfully(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: 'Old Description',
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
            ->with($board_id, $requester_id)
            ->willReturn($dummy_board_user);

        $this->task_repository_mock
            ->expects($this->once())
            ->method('save')
            ->with($this->identicalTo($dummy_task));

        $result = $this->use_case->execute($task_id, $requester_id, 'New Title', 'New Description', Task::STATUS_IN_PROGRESS, null);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertEquals('New Title', $result->getTitle());
        $this->assertEquals('New Description', $result->getDescription());
        $this->assertEquals(Task::STATUS_IN_PROGRESS, $result->getStatus());
    }

    public function testItThrowsExceptionIfRequesterIsViewerOnSourceBoard(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $viewer_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $board_id,
            user_id: $requester_id,
            role: BoardRole::VIEWER,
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
            ->with($board_id, $requester_id)
            ->willReturn($viewer_member);

        $this->task_repository_mock
            ->expects($this->never())
            ->method('save');

        try {
            $this->use_case->execute($task_id, $requester_id, 'New Title', null, null, null);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('User does not have permission to update this task.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfTargetBoardIsNotFound(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $source_board_id = uuid_create(UUID_TYPE_RANDOM);
        $target_board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $source_board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $source_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $source_board_id,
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
            ->with($source_board_id, $requester_id)
            ->willReturn($source_member);

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($target_board_id)
            ->willReturn(null);

        $this->task_repository_mock
            ->expects($this->never())
            ->method('save');

        try {
            $this->use_case->execute($task_id, $requester_id, null, null, null, $target_board_id);
            $this->fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $exception) {
            $this->assertEquals('Target board not found.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterHasNoAccessToTargetBoard(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $source_board_id = uuid_create(UUID_TYPE_RANDOM);
        $target_board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $source_board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $source_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $source_board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $target_board = new Board(
            id: $target_board_id,
            name: 'Target Board Name',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($target_board_id)
            ->willReturn($target_board);

        $this->board_user_repository_mock
            ->expects($this->exactly(2))
            ->method('findByBoardAndUser')
            ->willReturnCallback(fn(string $board_id, string $user_id) => $board_id === $source_board_id ? $source_member : null);

        $this->task_repository_mock
            ->expects($this->never())
            ->method('save');

        try {
            $this->use_case->execute($task_id, $requester_id, null, null, null, $target_board_id);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('User does not have permission to move tasks to the target board.', $exception->getMessage());
        }
    }

    public function testItThrowsExceptionIfRequesterIsViewerOnTargetBoard(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $source_board_id = uuid_create(UUID_TYPE_RANDOM);
        $target_board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $source_board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $source_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $source_board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $target_board = new Board(
            id: $target_board_id,
            name: 'Target Board Name',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $target_viewer = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $target_board_id,
            user_id: $requester_id,
            role: BoardRole::VIEWER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($target_board_id)
            ->willReturn($target_board);

        $this->board_user_repository_mock
            ->expects($this->exactly(2))
            ->method('findByBoardAndUser')
            ->willReturnCallback(fn(string $board_id, string $user_id) => $board_id === $source_board_id ? $source_member : $target_viewer);

        $this->task_repository_mock
            ->expects($this->never())
            ->method('save');

        try {
            $this->use_case->execute($task_id, $requester_id, null, null, null, $target_board_id);
            $this->fail('Expected ForbiddenException was not thrown.');
        } catch (ForbiddenException $exception) {
            $this->assertEquals('User does not have permission to move tasks to the target board.', $exception->getMessage());
        }
    }

    public function testItMovesTaskAndUnassignsUsersNotInTargetBoard(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $outsider_user_id = uuid_create(UUID_TYPE_RANDOM);
        $source_board_id = uuid_create(UUID_TYPE_RANDOM);
        $target_board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $source_board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $source_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $source_board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $target_board = new Board(
            id: $target_board_id,
            name: 'Target Board Name',
            description: null,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $target_member = new BoardUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            board_id: $target_board_id,
            user_id: $requester_id,
            role: BoardRole::MEMBER,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $assigned_kept = new TaskUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            task_id: $task_id,
            user_id: $requester_id,
            created_at: new DateTimeImmutable()
        );

        $assigned_removed = new TaskUser(
            id: uuid_create(UUID_TYPE_RANDOM),
            task_id: $task_id,
            user_id: $outsider_user_id,
            created_at: new DateTimeImmutable()
        );

        $this->task_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($task_id)
            ->willReturn($dummy_task);

        $this->board_repository_mock
            ->expects($this->once())
            ->method('findById')
            ->with($target_board_id)
            ->willReturn($target_board);

        $this->board_user_repository_mock
            ->expects($this->exactly(2))
            ->method('findByBoardAndUser')
            ->willReturnCallback(fn(string $board_id, string $user_id) => $board_id === $source_board_id ? $source_member : $target_member);

        $this->board_user_repository_mock
            ->expects($this->once())
            ->method('findByBoardId')
            ->with($target_board_id)
            ->willReturn([$target_member]);

        $this->task_user_repository_mock
            ->expects($this->once())
            ->method('findByTaskId')
            ->with($task_id)
            ->willReturn([$assigned_kept, $assigned_removed]);

        $this->task_user_repository_mock
            ->expects($this->once())
            ->method('delete')
            ->with($task_id, $outsider_user_id);

        $this->task_repository_mock
            ->expects($this->once())
            ->method('save')
            ->with($this->identicalTo($dummy_task));

        $result = $this->use_case->execute($task_id, $requester_id, null, null, null, $target_board_id);

        $this->assertEquals($target_board_id, $result->getBoardId());
    }

    public function testItDoesNotCheckTargetBoardWhenBoardIdIsUnchanged(): void
    {
        $task_id = uuid_create(UUID_TYPE_RANDOM);
        $requester_id = uuid_create(UUID_TYPE_RANDOM);
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $dummy_task = new Task(
            id: $task_id,
            title: 'Old Title',
            description: null,
            status: Task::STATUS_PENDING,
            board_id: $board_id,
            created_at: new DateTimeImmutable(),
            updated_at: new DateTimeImmutable()
        );

        $source_member = new BoardUser(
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
            ->with($board_id, $requester_id)
            ->willReturn($source_member);

        $this->board_repository_mock
            ->expects($this->never())
            ->method('findById');

        $this->task_user_repository_mock
            ->expects($this->never())
            ->method('findByTaskId');

        $this->task_repository_mock
            ->expects($this->once())
            ->method('save')
            ->with($this->identicalTo($dummy_task));

        $result = $this->use_case->execute($task_id, $requester_id, 'Updated Title', null, null, $board_id);

        $this->assertEquals($board_id, $result->getBoardId());
        $this->assertEquals('Updated Title', $result->getTitle());
    }
}
