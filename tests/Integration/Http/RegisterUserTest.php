<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Repository\UserRepository;
use PDOException;

final class RegisterUserTest extends HttpTestCase
{
    private const USER = ['nickname' => 'nickname', 'email' => 'test@example.com', 'password' => 'password123'];

    public function testItRejectsAnEmailThatIsAlreadyRegistered(): void
    {
        $this->assertSame(201, $this->request('POST', '/api/users', self::USER)->getStatusCode());

        $response = $this->request('POST', '/api/users', self::USER);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame(
            ['status' => 'error', 'message' => 'A user with this email already exists.'],
            json_decode((string) $response->getBody(), true)
        );
    }

    public function testItTreatsEmailsAsCaseInsensitive(): void
    {
        $this->assertSame(201, $this->request('POST', '/api/users', self::USER)->getStatusCode());

        $other_case = ['email' => 'Test@Example.com'] + self::USER;

        $this->assertSame(409, $this->request('POST', '/api/users', $other_case)->getStatusCode());
        $this->assertSame(200, $this->request('POST', '/api/login', $other_case)->getStatusCode());
    }

    public function testItDoesNotShowDatabaseErrors(): void
    {
        $this->expectErrorLog();

        $user_repository = $this->createStub(UserRepository::class);
        $user_repository->method('save')->willThrowException(new PDOException('SQLSTATE[42P01]: Undefined table'));
        $this->container->set(UserRepository::class, $user_repository);

        $response = $this->request('POST', '/api/users', self::USER);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertStringNotContainsString('SQLSTATE', (string) $response->getBody());
    }
}
