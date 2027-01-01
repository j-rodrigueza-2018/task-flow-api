<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence;

use App\Domain\Entity\User;
use App\Domain\Exception\ConflictException;
use App\Infrastructure\Persistence\PostgresUserRepository;
use DateTimeImmutable;
use PDOException;
use Tests\Integration\IntegrationTestCase;

final class PostgresUserRepositoryTest extends IntegrationTestCase
{
    public function testItDoesNotSaveTwoUsersWithTheSameEmail(): void
    {
        $existing_user = $this->createUser();
        $now = new DateTimeImmutable();

        $this->expectException(ConflictException::class);
        $this->expectExceptionMessageIs('A user with this email already exists.');

        new PostgresUserRepository($this->pdo)->save(
            new User(uuid_create(UUID_TYPE_RANDOM), 'nickname', $existing_user->getEmail(), 'password_hash', $now, $now)
        );
    }

    public function testTheDatabaseRejectsEmailsWithUppercase(): void
    {
        $this->createUser();

        $this->expectException(PDOException::class);
        $this->expectExceptionMessageMatches('/chk_users_email_lowercase/');

        $this->pdo->exec('UPDATE users SET email = UPPER(email)');
    }
}
