<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\Task;
use App\Domain\Repository\TaskRepository;
use DateTimeImmutable;
use Override;
use PDO;

final class PostgresTaskRepository implements TaskRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    #[Override]
    public function save(Task $task): void
    {
        $stmt = $this->pdo->prepare(<<<EOH
            INSERT INTO tasks (id, title, description, status, board_id, created_at, updated_at, deleted_at)
            VALUES (:id, :title, :description, :status, :board_id, :created_at, :updated_at, :deleted_at)
            ON CONFLICT (id) DO UPDATE SET
                title = EXCLUDED.title,
                description = EXCLUDED.description,
                status = EXCLUDED.status,
                board_id = EXCLUDED.board_id,
                updated_at = EXCLUDED.updated_at,
                deleted_at = EXCLUDED.deleted_at
        EOH);

        $stmt->execute([
            ':id' => $task->getId(),
            ':title' => $task->getTitle(),
            ':description' => $task->getDescription(),
            ':status' => $task->getStatus(),
            ':board_id' => $task->getBoardId(),
            ':created_at' => $task->getCreatedAt()->format('Y-m-d H:i:s'),
            ':updated_at' => $task->getUpdatedAt()->format('Y-m-d H:i:s'),
            ':deleted_at' => $task->isDeleted() ? $task->getDeletedAt()->format('Y-m-d H:i:s') : null,
        ]);
    }

    #[Override]
    public function delete(Task $task): void
    {
        $stmt = $this->pdo->prepare('UPDATE tasks SET updated_at = :updated_at,deleted_at = :deleted_at WHERE id = :id');
        $stmt->execute([
            ':id' => $task->getId(),
            ':updated_at' => $task->getUpdatedAt()->format('Y-m-d H:i:s'),
            ':deleted_at' => $task->getDeletedAt()->format('Y-m-d H:i:s'),
        ]);
    }

    #[Override]
    public function findById(string $id): ?Task
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    #[Override]
    public function findByUserId(string $user_id): array
    {
        $stmt = $this->pdo->prepare(<<<EOH
            SELECT 
                T.*
            FROM tasks T
            JOIN task_users TU ON T.id = TU.task_id
            JOIN boards B ON B.id = T.board_id
            WHERE
                TU.user_id = :user_id
                AND T.deleted_at IS NULL
                AND B.deleted_at IS NULL
            ORDER BY T.created_at DESC
        EOH);

        $stmt->execute([':user_id' => $user_id]);

        $tasks = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tasks[] = $this->hydrate($row);
        }

        return $tasks;
    }

    #[Override]
    public function findByBoardId(string $board_id): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE board_id = :board_id AND deleted_at IS NULL ORDER BY created_at DESC');
        $stmt->execute([':board_id' => $board_id]);

        $tasks = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tasks[] = $this->hydrate($row);
        }

        return $tasks;
    }

    /**
     * Hydrate a Task entity from a database row.
     * 
     * @param array $row_data The associative array representing a database row.
     * 
     * @return Task The hydrated Task entity.
     */
    private function hydrate(array $row_data): Task
    {
        return new Task(
            id: $row_data['id'],
            title: $row_data['title'],
            description: $row_data['description'],
            status: $row_data['status'],
            board_id: $row_data['board_id'],
            created_at: new DateTimeImmutable($row_data['created_at']),
            updated_at: new DateTimeImmutable($row_data['updated_at']),
            deleted_at: isset($row_data['deleted_at']) ? new DateTimeImmutable($row_data['deleted_at']) : null
        );
    }
}
