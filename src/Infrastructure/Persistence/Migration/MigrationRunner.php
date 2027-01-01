<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Migration;

use Closure;
use PDO;
use RuntimeException;
use Throwable;

final class MigrationRunner
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $directory
    ) {}

    /**
     * Executes the pending migrations in name order, each one in its own transaction.
     *
     * @param Closure(string): void|null $on_executed Receives the file name of each migration once it is committed.
     *
     * @return string[] The file names of the executed migrations.
     *
     * @throws RuntimeException If there are no migration files or one of them fails. The previous ones are kept.
     */
    public function run(?Closure $on_executed = null): array
    {
        $files = $this->findFiles();

        $this->pdo->exec(<<<EOH
            CREATE TABLE IF NOT EXISTS schema_migrations (
                filename VARCHAR(255) PRIMARY KEY,
                executed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        EOH);

        $recorded = $this->pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

        $executed = [];
        foreach ($files as $filename => $file) {
            if (in_array($filename, $recorded, true)) {
                continue;
            }

            $this->execute($filename, $file);
            $executed[] = $filename;

            if ($on_executed !== null) {
                $on_executed($filename);
            }
        }

        return $executed;
    }

    /**
     * Finds the migration files in the configured directory and returns them sorted by name.
     * 
     * @return array<string, string> The path of each migration file, indexed by file name.
     */
    private function findFiles(): array
    {
        $paths = glob("{$this->directory}/*.sql");

        // An empty result means a wrong directory, which must not look like an up to date database
        if ($paths === false || $paths === []) {
            throw new RuntimeException("No migration files found in {$this->directory}.");
        }

        $files = [];
        foreach ($paths as $path) {
            $files[basename($path)] = $path;
        }
        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * Executes a single migration file in a transaction and records it in the database.
     *
     * @param string $filename The name of the migration file.
     * @param string $file The path of the migration file.
     * 
     * @return void
     * 
     * @throws RuntimeException If the file cannot be read or the SQL fails.
     */
    private function execute(string $filename, string $file): void
    {
        $sql = is_file($file) && is_readable($file) ? file_get_contents($file) : false;
        if ($sql === false) {
            throw new RuntimeException("Migration {$filename} failed: the file cannot be read.");
        }

        try {
            $this->pdo->beginTransaction();
            $this->pdo->exec($sql);

            $stmt = $this->pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (:filename)');
            $stmt->execute(['filename' => $filename]);

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw new RuntimeException(
                "Migration {$filename} failed: {$exception->getMessage()}",
                previous: $exception
            );
        }
    }
}
