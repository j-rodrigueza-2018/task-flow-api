<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Repository\UserRepository;
use RuntimeException;

final class ErrorResponseTest extends HttpTestCase
{
    public function testItLogsUnexpectedErrorsWithoutShowingTheirDetails(): void
    {
        $this->expectErrorLog();

        $user_repository = $this->createStub(UserRepository::class);
        $user_repository->method('findByEmail')->willThrowException(new RuntimeException('Internal details.'));
        $this->container->set(UserRepository::class, $user_repository);

        $response = $this->request('POST', '/api/login', ['email' => 'test@example.com', 'password' => 'password']);

        $this->assertError(500, 'Internal server error.', $response);
    }

    public function testItDoesNotServeRequestsWithAnUnsafeJwtSecret(): void
    {
        $this->expectErrorLog();

        $secret = getenv('JWT_SECRET');
        putenv('JWT_SECRET=too_short');

        try {
            $this->assertError(500, 'Internal server error.', $this->request('GET', '/api/health'));
        } finally {
            putenv("JWT_SECRET={$secret}");
        }
    }

    public function testItRejectsInvalidData(): void
    {
        $response = $this->request('POST', '/api/users', [
            'nickname' => 'nickname',
            'email' => 'not an email',
            'password' => 'password123',
        ]);

        $this->assertError(400, 'The email is not valid.', $response);
    }

    public function testItRejectsWrongCredentials(): void
    {
        $response = $this->request('POST', '/api/login', ['email' => 'test@example.com', 'password' => 'password']);

        $this->assertError(401, 'Invalid email or password.', $response);
    }

    public function testItRejectsRequestsWithoutToken(): void
    {
        $this->assertError(401, 'Token missing or malformed.', $this->request('GET', '/api/private/me'));
    }

    public function testItDoesNotShowWhyATokenIsInvalid(): void
    {
        $response = $this->request('GET', '/api/private/me', headers: ['Authorization' => 'Bearer invalid.jwt.token']);

        $this->assertError(401, 'Invalid or expired token.', $response);
    }

    public function testItListsTheAllowedMethods(): void
    {
        $response = $this->request('DELETE', '/api/login');

        $this->assertSame(405, $response->getStatusCode());
        $this->assertStringContainsString('POST', $response->getHeaderLine('Allow'));
    }
}
