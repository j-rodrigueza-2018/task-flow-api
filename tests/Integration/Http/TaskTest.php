<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Entity\Board;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Enum\BoardRole;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

final class TaskTest extends HttpTestCase
{
    private User $member;
    private User $viewer;
    private Board $board;
    private Task $task;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->member = $this->createUser();
        $this->viewer = $this->createUser();
        $this->board = $this->createBoard();
        $this->addMember($this->board, $this->member);
        $this->addMember($this->board, $this->viewer, BoardRole::VIEWER);
        $this->task = $this->createTask($this->board);
    }

    public static function writeEndpoints(): array
    {
        return [
            'update task' => ['PATCH', '', ['title' => 'Updated Task']],
            'delete task' => ['DELETE', ''],
            'add user' => ['POST', '/users', ['user_id' => '{member}']],
            'delete user' => ['DELETE', '/users/{member}'],
        ];
    }

    public static function taskEndpoints(): array
    {
        return ['get task' => ['GET', ''], ...self::writeEndpoints()];
    }

    #[DataProvider('taskEndpoints')]
    public function testItRejectsUsersWhoAreNotMembers(string $method, string $path, ?array $body = null): void
    {
        $response = $this->taskRequest($this->createUser(), $this->task->getId(), $method, $path, $body);

        $this->assertSame(403, $response->getStatusCode());
    }

    #[DataProvider('writeEndpoints')]
    public function testItRejectsChangesFromViewers(string $method, string $path, ?array $body = null): void
    {
        $response = $this->taskRequest($this->viewer, $this->task->getId(), $method, $path, $body);

        $this->assertSame(403, $response->getStatusCode());
    }

    #[DataProvider('taskEndpoints')]
    public function testItDoesNotFindMissingTasks(string $method, string $path, ?array $body = null): void
    {
        $response = $this->taskRequest($this->member, uuid_create(UUID_TYPE_RANDOM), $method, $path, $body);

        $this->assertError(404, 'Task not found.', $response);
    }

    #[DataProvider('taskEndpoints')]
    public function testItRejectsMalformedTaskIds(string $method, string $path, ?array $body = null): void
    {
        $response = $this->taskRequest($this->member, 'not-a-uuid', $method, $path, $body);

        $this->assertError(400, 'The task_id must be a valid UUID.', $response);
    }

    public function testItRejectsMalformedIdsInTheRequest(): void
    {
        $id = $this->task->getId();
        $new_task = ['board_id' => 'not-a-uuid', 'title' => 'New Task'];

        $this->assertError(400, 'The board_id must be a valid UUID.', $this->requestAs($this->member, 'POST', '/api/private/tasks', $new_task));
        $this->assertError(400, 'The board_id must be a valid UUID.', $this->taskRequest($this->member, $id, 'PATCH', '', ['board_id' => 'not-a-uuid']));
        $this->assertError(400, 'The user_id must be a valid UUID.', $this->taskRequest($this->member, $id, 'POST', '/users', ['user_id' => 'not-a-uuid']));
        $this->assertError(400, 'The user_id must be a valid UUID.', $this->taskRequest($this->member, $id, 'DELETE', '/users/not-a-uuid'));
    }

    public function testItRejectsNewTasksWithoutPermission(): void
    {
        $body = ['board_id' => $this->board->getId(), 'title' => 'New Task'];

        $this->assertSame(403, $this->requestAs($this->createUser(), 'POST', '/api/private/tasks', $body)->getStatusCode());
        $this->assertSame(403, $this->requestAs($this->viewer, 'POST', '/api/private/tasks', $body)->getStatusCode());
    }

    public function testItDoesNotFindMissingBoards(): void
    {
        $board_id = uuid_create(UUID_TYPE_RANDOM);

        $this->assertError(
            404,
            'Board not found.',
            $this->requestAs($this->member, 'POST', '/api/private/tasks', ['board_id' => $board_id, 'title' => 'New Task'])
        );
        $this->assertError(
            404,
            'Target board not found.',
            $this->taskRequest($this->member, $this->task->getId(), 'PATCH', '', ['board_id' => $board_id])
        );
    }

    public function testItRejectsMovingTasksToOtherBoardsWithoutPermission(): void
    {
        $target_board = $this->createBoard();

        $this->assertError(
            403,
            'User does not have permission to move tasks to the target board.',
            $this->taskRequest($this->member, $this->task->getId(), 'PATCH', '', ['board_id' => $target_board->getId()])
        );
    }

    public function testAMemberCanUseEveryEndpoint(): void
    {
        $created = $this->requestAs($this->member, 'POST', '/api/private/tasks', ['board_id' => $this->board->getId(), 'title' => 'New Task']);
        $id = $this->task->getId();

        $this->assertSame(201, $created->getStatusCode());
        $this->assertSame(200, $this->requestAs($this->member, 'GET', '/api/private/tasks')->getStatusCode());
        $this->assertSame(200, $this->taskRequest($this->member, $id, 'GET', '')->getStatusCode());
        $this->assertSame(200, $this->taskRequest($this->member, $id, 'PATCH', '', ['title' => 'Updated Task'])->getStatusCode());
        $this->assertSame(201, $this->taskRequest($this->member, $id, 'POST', '/users', ['user_id' => '{member}'])->getStatusCode());
        $this->assertSame(200, $this->taskRequest($this->member, $id, 'DELETE', '/users/{member}')->getStatusCode());
        $this->assertSame(200, $this->taskRequest($this->member, $id, 'DELETE', '')->getStatusCode());
    }

    public function testItRejectsInvalidData(): void
    {
        $this->assertError(
            400,
            'The board_id cannot be empty.',
            $this->requestAs($this->member, 'POST', '/api/private/tasks', ['title' => 'New Task'])
        );
        $this->assertError(
            400,
            'The title must be between 3 and 255 characters long.',
            $this->taskRequest($this->member, $this->task->getId(), 'PATCH', '', ['title' => 'No'])
        );
        $this->assertError(
            400,
            'The user_id cannot be empty.',
            $this->taskRequest($this->member, $this->task->getId(), 'POST', '/users', [])
        );
    }

    public function testItRejectsInvalidAssignments(): void
    {
        $this->assertError(
            404,
            'The user is not related to this task.',
            $this->taskRequest($this->member, $this->task->getId(), 'DELETE', '/users/{member}')
        );
        $this->assertError(
            409,
            'The user must be a member of the board to be assigned to its tasks.',
            $this->taskRequest($this->member, $this->task->getId(), 'POST', '/users', ['user_id' => $this->createUser()->getId()])
        );

        $this->assignTask($this->task, $this->member);

        $this->assertError(
            409,
            'The user is already assigned to this task.',
            $this->taskRequest($this->member, $this->task->getId(), 'POST', '/users', ['user_id' => '{member}'])
        );
    }

    private function taskRequest(User $user, string $task_id, string $method, string $path, ?array $body = null): ResponseInterface
    {
        $replace = fn(string $value) => str_replace('{member}', $this->member->getId(), $value);

        return $this->requestAs(
            $user,
            $method,
            "/api/private/tasks/{$task_id}{$replace($path)}",
            $body === null ? null : array_map($replace, $body)
        );
    }
}
