<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence\Migration;

use App\Infrastructure\Persistence\Migration\MigrationRunner;
use Override;
use PDO;
use RuntimeException;
use Tests\Integration\IntegrationTestCase;

final class MigrationRunnerTest extends IntegrationTestCase
{
    private const SCHEMA = 'migration_runner_test';

    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('migrations_', true);
        mkdir($this->directory);

        // The connection is shared, so these migrations run in their own schema
        $this->pdo->exec('CREATE SCHEMA ' . self::SCHEMA);
        $this->pdo->exec('SET search_path TO ' . self::SCHEMA);
    }

    #[Override]
    protected function tearDown(): void
    {
        array_map(unlink(...), glob("{$this->directory}/*"));
        rmdir($this->directory);

        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        $this->pdo->exec('RESET search_path');
        $this->pdo->exec('DROP SCHEMA IF EXISTS ' . self::SCHEMA . ' CASCADE');

        parent::tearDown();
    }

    public function testRunExecutesPendingMigrationsInOrder(): void
    {
        // Created in reverse order, and the second one needs the table of the first one
        $this->addMigration('002_add_name.sql', 'ALTER TABLE items ADD COLUMN name TEXT;');
        $this->addMigration('001_create_items.sql', 'CREATE TABLE items (id INT);');

        $reported = [];
        $executed = $this->createRunner()->run(function (string $filename) use (&$reported): void {
            $reported[] = $filename;
        });

        $this->assertSame(['001_create_items.sql', '002_add_name.sql'], $executed);
        $this->assertSame($executed, $reported);
        $this->assertSame($executed, $this->findRecorded());
        $this->assertSame(['id', 'name'], $this->findColumns('items'));
    }

    public function testRunDoesNothingWhenThereAreNoPendingMigrations(): void
    {
        // Not idempotent: it would fail if it were executed again
        $this->addMigration('001_create_items.sql', 'CREATE TABLE items (id INT);');

        $this->createRunner()->run();

        $this->assertSame([], $this->createRunner()->run());
        $this->assertSame(['001_create_items.sql'], $this->findRecorded());
    }

    public function testRunExecutesOnlyTheNewMigration(): void
    {
        $this->addMigration('001_create_items.sql', 'CREATE TABLE items (id INT);');
        $this->createRunner()->run();

        $this->addMigration('002_add_name.sql', 'ALTER TABLE items ADD COLUMN name TEXT;');

        $this->assertSame(['002_add_name.sql'], $this->createRunner()->run());
        $this->assertSame(['001_create_items.sql', '002_add_name.sql'], $this->findRecorded());
    }

    public function testRunRollsBackTheFailedMigrationAndResumesFromIt(): void
    {
        $this->addMigration('001_create_items.sql', 'CREATE TABLE items (id INT);');
        $this->addMigration('002_broken.sql', <<<EOH
            ALTER TABLE items ADD COLUMN name TEXT;
            INSERT INTO items (id, name) VALUES (1, 'first');
            ALTER TABLE missing_table ADD COLUMN name TEXT;
        EOH);
        $this->addMigration('003_create_labels.sql', 'CREATE TABLE labels (id INT);');

        try {
            $this->createRunner()->run();
            $this->fail('The broken migration must throw an exception.');
        } catch (RuntimeException $exception) {
            $this->assertStringStartsWith('Migration 002_broken.sql failed: ', $exception->getMessage());
        }

        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame(['001_create_items.sql'], $this->findRecorded());
        $this->assertSame(['id'], $this->findColumns('items'));
        $this->assertSame(0, $this->pdo->query('SELECT COUNT(*) FROM items')->fetchColumn());
        $this->assertSame([], $this->findColumns('labels'));

        $this->addMigration('002_broken.sql', 'ALTER TABLE items ADD COLUMN name TEXT;');

        $this->assertSame(['002_broken.sql', '003_create_labels.sql'], $this->createRunner()->run());
    }

    public function testRunThrowsExceptionWhenAFileCannotBeRead(): void
    {
        // A broken link, because file permissions do not apply to root
        symlink("{$this->directory}/missing", "{$this->directory}/001_unreadable.sql");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Migration 001_unreadable.sql failed: the file cannot be read.');

        $this->createRunner()->run();
    }

    public function testRunThrowsExceptionWhenThereAreNoFiles(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs("No migration files found in {$this->directory}.");

        $this->createRunner()->run();
    }

    private function createRunner(): MigrationRunner
    {
        return new MigrationRunner($this->pdo, $this->directory);
    }

    private function addMigration(string $filename, string $sql): void
    {
        file_put_contents("{$this->directory}/{$filename}", $sql);
    }

    /**
     * @return string[]
     */
    private function findRecorded(): array
    {
        return $this->pdo
            ->query('SELECT filename FROM schema_migrations ORDER BY filename')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return string[] The columns of the table, or an empty array if it does not exist.
     */
    private function findColumns(string $table): array
    {
        $stmt = $this->pdo->prepare(<<<EOH
            SELECT C.column_name
            FROM information_schema.columns C
            WHERE C.table_schema = CURRENT_SCHEMA AND C.table_name = :table
            ORDER BY C.ordinal_position
        EOH);
        $stmt->execute(['table' => $table]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
