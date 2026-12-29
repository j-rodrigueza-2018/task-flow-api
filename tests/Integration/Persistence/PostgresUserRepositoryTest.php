<?php

declare(strict_types=1);

namespace Tests\Integration\Persistence;

use App\Domain\Entity\User;
use App\Infrastructure\Persistence\PostgresUserRepository;
use DateTimeImmutable;
use DomainException;
use Tests\Integration\IntegrationTestCase;

final class PostgresUserRepositoryTest extends IntegrationTestCase
{
    public function testItDoesNotSaveTwoUsersWithTheSameEmail(): void
    {
        $existing_user = $this->createUser();
        $now = new DateTimeImmutable();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageIs('A user with this email already exists.');

        new PostgresUserRepository($this->pdo)->save(
            new User(uuid_create(UUID_TYPE_RANDOM), 'nickname', $existing_user->getEmail(), 'password_hash', $now, $now)
        );
    }
}
