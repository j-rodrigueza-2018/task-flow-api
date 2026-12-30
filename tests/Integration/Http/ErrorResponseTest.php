<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use Psr\Http\Message\ResponseInterface;

final class ErrorResponseTest extends HttpTestCase
{
    public function testItLogsUnexpectedErrorsWithoutShowingTheirDetails(): void
    {
        $this->expectErrorLog();

        $response = $this->request('POST', '/api/login', ['email' => ['not a string'], 'password' => 'password']);

        $this->assertError(500, 'Internal server error.', $response);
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

    private function assertError(int $status_code, string $message, ResponseInterface $response): void
    {
        $this->assertSame($status_code, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame(
            ['status' => 'error', 'message' => $message],
            json_decode((string) $response->getBody(), true)
        );
    }
}
