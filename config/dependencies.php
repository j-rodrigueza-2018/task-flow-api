<?php

declare(strict_types=1);

use App\Application\UseCase\User\LoginUserUseCase;
use App\Domain\Repository\BoardRepository;
use App\Domain\Repository\BoardUserRepository;
use App\Domain\Repository\TaskRepository;
use App\Domain\Repository\TaskUserRepository;
use App\Domain\Repository\UserRepository;
use App\Infrastructure\Http\Middleware\AuthMiddleware;
use App\Infrastructure\Http\Middleware\CorsMiddleware;
use App\Infrastructure\Persistence\PostgresBoardRepository;
use App\Infrastructure\Persistence\PostgresBoardUserRepository;
use App\Infrastructure\Persistence\PostgresTaskRepository;
use App\Infrastructure\Persistence\PostgresTaskUserRepository;
use App\Infrastructure\Persistence\PostgresUserRepository;
use App\Infrastructure\Security\JwtSecretValidator;

use function DI\autowire;
use function DI\get;

return [
    PDO::class => function () {
        $host = getenv('DB_HOST');
        $port = getenv('DB_PORT');
        $db_name = getenv('DB_NAME');
        $user = getenv('DB_USER');
        $pass = getenv('DB_PASS');

        $dsn = "pgsql:host={$host};port={$port};dbname={$db_name}";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    },

    UserRepository::class => autowire(PostgresUserRepository::class),
    TaskRepository::class => autowire(PostgresTaskRepository::class),
    TaskUserRepository::class => autowire(PostgresTaskUserRepository::class),
    BoardRepository::class => autowire(PostgresBoardRepository::class),
    BoardUserRepository::class => autowire(PostgresBoardUserRepository::class),

    'jwt_secret' => fn(JwtSecretValidator $validator) => $validator->validate(getenv('JWT_SECRET')),

    AuthMiddleware::class => autowire()->constructorParameter(
        'jwt_secret',
        get('jwt_secret')
    ),

    CorsMiddleware::class => autowire()->constructorParameter(
        'allowed_origins',
        ['http://localhost:8080']
    ),

    LoginUserUseCase::class => autowire()->constructorParameter(
        'jwt_secret',
        get('jwt_secret')
    )
];
