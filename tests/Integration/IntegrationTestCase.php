<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Entity\Board;
use App\Domain\Entity\BoardUser;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskUser;
use App\Domain\Entity\User;
use App\Domain\Enum\BoardRole;
use App\Domain\ValueObject\Email;
use App\Infrastructure\Persistence\Migration\MigrationRunner;
use App\Infrastructure\Persistence\PostgresBoardRepository;
use App\Infrastructure\Persistence\PostgresBoardUserRepository;
use App\Infrastructure\Persistence\PostgresTaskRepository;
use App\Infrastructure\Persistence\PostgresTaskUserRepository;
use App\Infrastructure\Persistence\PostgresUserRepository;
use DateTimeImmutable;
use Override;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Runs each test against a real PostgreSQL database that is separate from the development one.
 */
abstract class IntegrationTestCase extends TestCase
{
    private const DATABASE_NAME = 'task_flow_test';

    private static ?PDO $connection = null;

    protected PDO $pdo;

    #[Override]
    protected function setUp(): void
    {
        $this->pdo = self::$connection ??= self::createDatabase();
        $this->pdo->exec('TRUNCATE users, boards, tasks, board_users, task_users');
    }

    protected function createUser(): User
    {
        $id = uuid_create(UUID_TYPE_RANDOM);
        $now = new DateTimeImmutable();
        $user = new User($id, 'nickname', new Email("{$id}@example.com"), 'password_hash', $now, $now);

        new PostgresUserRepository($this->pdo)->save($user);

        return $user;
    }

    protected function createBoard(): Board
    {
        $now = new DateTimeImmutable();
        $board = new Board(uuid_create(UUID_TYPE_RANDOM), 'Test Board', null, $now, $now);

        new PostgresBoardRepository($this->pdo)->save($board);

        return $board;
    }

    protected function createTask(Board $board): Task
    {
        $now = new DateTimeImmutable();
        $task = new Task(uuid_create(UUID_TYPE_RANDOM), 'Test Task', null, Task::STATUS_PENDING, $board->getId(), $now, $now);

        new PostgresTaskRepository($this->pdo)->save($task);

        return $task;
    }

    protected function addMember(Board $board, User $user, BoardRole $role = BoardRole::MEMBER): void
    {
        $now = new DateTimeImmutable();

        new PostgresBoardUserRepository($this->pdo)->save(
            new BoardUser(uuid_create(UUID_TYPE_RANDOM), $board->getId(), $user->getId(), $role, $now, $now)
        );
    }

    protected function assignTask(Task $task, User $user): void
    {
        new PostgresTaskUserRepository($this->pdo)->save(
            new TaskUser(uuid_create(UUID_TYPE_RANDOM), $task->getId(), $user->getId(), new DateTimeImmutable())
        );
    }

    /**
     * Recreates the test database and builds its schema from the migrations.
     *
     * @return PDO The connection to the test database.
     */
    private static function createDatabase(): PDO
    {
        $server = self::connect('postgres');
        $server->exec('DROP DATABASE IF EXISTS ' . self::DATABASE_NAME . ' WITH (FORCE)');
        $server->exec('CREATE DATABASE ' . self::DATABASE_NAME);

        $pdo = self::connect(self::DATABASE_NAME);
        new MigrationRunner($pdo, __DIR__ . '/../../database/migrations')->run();

        return $pdo;
    }

    private static function connect(string $database): PDO
    {
        $host = getenv('DB_HOST');
        $port = getenv('DB_PORT');

        return new PDO("pgsql:host={$host};port={$port};dbname={$database}", getenv('DB_USER'), getenv('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
