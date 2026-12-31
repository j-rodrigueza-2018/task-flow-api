<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Entity\User;
use App\Domain\Enum\BoardRole;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

final class RequestBodyTest extends HttpTestCase
{
    private User $owner;
    private array $ids;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createUser();
        $board = $this->createBoard();
        $this->addMember($board, $this->owner, BoardRole::OWNER);
        $this->ids = ['{board}' => $board->getId(), '{task}' => $this->createTask($board)->getId()];
    }

    public static function textFields(): array
    {
        $user = ['nickname' => 'nickname', 'email' => 'test@example.com', 'password' => 'password123'];
        $board = ['name' => 'Test Board', 'description' => 'Text'];
        $task = ['board_id' => '{board}', 'title' => 'Test Task', 'description' => 'Text'];
        $member = ['user_id' => '{board}', 'role' => 'member'];

        return [
            'login: email' => ['POST', '/api/login', $user, 'email'],
            'login: password' => ['POST', '/api/login', $user, 'password'],
            'register: nickname' => ['POST', '/api/users', $user, 'nickname'],
            'register: email' => ['POST', '/api/users', $user, 'email'],
            'register: password' => ['POST', '/api/users', $user, 'password'],
            'create board: name' => ['POST', '/api/private/boards', $board, 'name'],
            'create board: description' => ['POST', '/api/private/boards', $board, 'description'],
            'update board: name' => ['PATCH', '/api/private/boards/{board}', $board, 'name'],
            'update board: description' => ['PATCH', '/api/private/boards/{board}', $board, 'description'],
            'add user to board: role' => ['POST', '/api/private/boards/{board}/users', $member, 'role'],
            'create task: title' => ['POST', '/api/private/tasks', $task, 'title'],
            'create task: description' => ['POST', '/api/private/tasks', $task, 'description'],
            'update task: title' => ['PATCH', '/api/private/tasks/{task}', $task, 'title'],
            'update task: description' => ['PATCH', '/api/private/tasks/{task}', $task, 'description'],
            'update task: status' => ['PATCH', '/api/private/tasks/{task}', $task, 'status'],
        ];
    }

    #[DataProvider('textFields')]
    public function testItRejectsInvalidTexts(string $method, string $path, array $body, string $field): void
    {
        $path = strtr($path, $this->ids);
        $body = array_map(fn(string $value) => strtr($value, $this->ids), $body);

        $this->assertError(
            400,
            "The {$field} must be a string.",
            $this->requestAs($this->owner, $method, $path, [...$body, $field => ['not a string']])
        );
        $this->assertError(
            400,
            "The {$field} contains invalid characters.",
            $this->requestAs($this->owner, $method, $path, [...$body, $field => "null byte\0"])
        );
    }
}
