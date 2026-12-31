<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Entity\Board;
use App\Domain\Entity\User;
use App\Domain\Enum\BoardRole;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

final class BoardTest extends HttpTestCase
{
    private User $owner;
    private User $member;
    private Board $board;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createUser();
        $this->member = $this->createUser();
        $this->board = $this->createBoard();
        $this->addMember($this->board, $this->owner, BoardRole::OWNER);
        $this->addMember($this->board, $this->member);
    }

    public static function boardEndpoints(): array
    {
        return [
            'get board' => ['GET', ''],
            'update board' => ['PATCH', '', ['name' => 'Updated Board']],
            'delete board' => ['DELETE', ''],
            'get tasks' => ['GET', '/tasks'],
            'get users' => ['GET', '/users'],
            'add user' => ['POST', '/users', ['user_id' => '{member}', 'role' => 'member']],
            'delete user' => ['DELETE', '/users/{member}'],
        ];
    }

    #[DataProvider('boardEndpoints')]
    public function testItRejectsUsersWhoAreNotMembers(string $method, string $path, ?array $body = null): void
    {
        $response = $this->boardRequest($this->createUser(), $this->board->getId(), $method, $path, $body);

        $this->assertSame(403, $response->getStatusCode());
    }

    #[DataProvider('boardEndpoints')]
    public function testItDoesNotFindMissingBoards(string $method, string $path, ?array $body = null): void
    {
        $response = $this->boardRequest($this->owner, uuid_create(UUID_TYPE_RANDOM), $method, $path, $body);

        $this->assertError(404, 'Board not found.', $response);
    }

    #[DataProvider('boardEndpoints')]
    public function testItRejectsMalformedBoardIds(string $method, string $path, ?array $body = null): void
    {
        $response = $this->boardRequest($this->owner, 'not-a-uuid', $method, $path, $body);

        $this->assertError(400, 'The board_id must be a valid UUID.', $response);
    }

    public function testItDoesNotAddMissingUsers(): void
    {
        $body = ['user_id' => uuid_create(UUID_TYPE_RANDOM), 'role' => 'member'];

        $this->assertError(404, 'User not found.', $this->boardRequest($this->owner, $this->board->getId(), 'POST', '/users', $body));
    }

    public function testItRejectsMalformedUserIds(): void
    {
        $message = 'The user_id must be a valid UUID.';
        $id = $this->board->getId();

        $this->assertError(400, $message, $this->boardRequest($this->owner, $id, 'POST', '/users', ['user_id' => 'not-a-uuid', 'role' => 'member']));
        $this->assertError(400, $message, $this->boardRequest($this->owner, $id, 'DELETE', '/users/not-a-uuid'));
    }

    public function testOnlyMembersCanSeeWhoBelongsToTheBoard(): void
    {
        $id = $this->board->getId();
        $outsider = $this->createUser();
        $path = "/users/{$this->createUser()->getId()}";

        $this->assertError(403, 'The requester is not a member of this board.', $this->boardRequest($outsider, $id, 'DELETE', '/users/{member}'));
        $this->assertError(403, 'The requester is not a member of this board.', $this->boardRequest($outsider, $id, 'DELETE', $path));
        $this->assertError(404, 'The user is not a member of this board.', $this->boardRequest($this->owner, $id, 'DELETE', $path));
    }

    public function testTheOwnerCanUseEveryEndpoint(): void
    {
        $created = $this->requestAs($this->owner, 'POST', '/api/private/boards', ['name' => 'Another Board']);
        $new_user = $this->createUser()->getId();
        $id = $this->board->getId();

        $this->assertSame(201, $created->getStatusCode());
        $this->assertSame(200, $this->requestAs($this->owner, 'GET', '/api/private/boards')->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'GET', '')->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'PATCH', '', ['name' => 'Updated Board'])->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'GET', '/tasks')->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'GET', '/users')->getStatusCode());
        $this->assertSame(201, $this->boardRequest($this->owner, $id, 'POST', '/users', ['user_id' => $new_user, 'role' => 'viewer'])->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'DELETE', "/users/{$new_user}")->getStatusCode());
        $this->assertSame(200, $this->boardRequest($this->owner, $id, 'DELETE', '')->getStatusCode());
    }

    public function testItRejectsInvalidData(): void
    {
        $this->assertError(
            400,
            'The name must be between 10 and 255 characters long.',
            $this->requestAs($this->owner, 'POST', '/api/private/boards', ['name' => 'Short'])
        );
        $this->assertError(
            400,
            'Invalid role provided. Please check the accepted roles.',
            $this->boardRequest($this->owner, $this->board->getId(), 'POST', '/users', ['user_id' => '{member}', 'role' => 'boss'])
        );
    }

    public function testItRejectsConflicts(): void
    {
        $this->assertError(
            409,
            'The user is already a member of this board.',
            $this->boardRequest($this->owner, $this->board->getId(), 'POST', '/users', ['user_id' => '{member}', 'role' => 'member'])
        );
        $this->assertError(
            409,
            'An owner cannot leave the board. You must delete it instead.',
            $this->boardRequest($this->owner, $this->board->getId(), 'DELETE', "/users/{$this->owner->getId()}")
        );
    }

    private function boardRequest(User $user, string $board_id, string $method, string $path, ?array $body = null): ResponseInterface
    {
        $replace = fn(string $value) => str_replace('{member}', $this->member->getId(), $value);

        return $this->requestAs(
            $user,
            $method,
            "/api/private/boards/{$board_id}{$replace($path)}",
            $body === null ? null : array_map($replace, $body)
        );
    }
}
