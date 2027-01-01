<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Migration\MigrationRunner;

require_once __DIR__ . '/../vendor/autoload.php';

$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$db_name = getenv('DB_NAME');
$user = getenv('DB_USER');
$password = getenv('DB_PASS');

$data_source_name = "pgsql:host={$host};port={$port};dbname={$db_name}";

try {
    $pdo = new PDO(
        $data_source_name,
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    echo "Connected to the database successfully." . PHP_EOL;

    $executed = new MigrationRunner(
        pdo: $pdo,
        directory: __DIR__ . '/../database/migrations'
    )->run(
        function (string $filename): void {
            echo "Migration {$filename} executed successfully." . PHP_EOL;
        }
    );

    if ($executed === []) {
        echo "No pending migrations." . PHP_EOL;
    }
} catch (RuntimeException $exception) {
    // PDOException is a RuntimeException too
    echo "Error: " . $exception->getMessage() . PHP_EOL;
    exit(1);
}
