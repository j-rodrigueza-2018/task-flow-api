<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

final class ErrorResponseTest extends HttpTestCase
{
    public function testItLogsUnexpectedErrorsWithoutShowingTheirDetails(): void
    {
        $this->expectErrorLog();

        $response = $this->request('POST', '/api/login', ['email' => ['not a string'], 'password' => 'password']);

        $body = (string) $response->getBody();
        $this->assertSame(500, $response->getStatusCode());
        $this->assertStringNotContainsString('TypeError', $body);
        $this->assertStringNotContainsString('LoginUserUseCase', $body);
        $this->assertStringNotContainsString('.php', $body);
    }

    public function testItDoesNotShowWhyATokenIsInvalid(): void
    {
        $response = $this->request('GET', '/api/private/me', headers: ['Authorization' => 'Bearer invalid.jwt.token']);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(['error' => 'Invalid or expired token.'], json_decode((string) $response->getBody(), true));
    }
}
