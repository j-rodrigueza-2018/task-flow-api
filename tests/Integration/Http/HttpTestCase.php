<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Domain\Entity\User;
use DI\Container;
use Firebase\JWT\JWT;
use Override;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use Tests\Integration\IntegrationTestCase;

/**
 * Sends requests to the whole application, using the test database.
 */
abstract class HttpTestCase extends IntegrationTestCase
{
    protected Container $container;

    private App $app;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app = require __DIR__ . '/../../../config/app.php';

        /** @var Container $container */
        $container = $this->app->getContainer();
        $container->set(PDO::class, $this->pdo);
        $this->container = $container;
    }

    protected function request(string $method, string $path, ?array $body = null, array $headers = []): ResponseInterface
    {
        $request = new ServerRequestFactory()
            ->createServerRequest($method, $path)
            ->withHeader('Accept', 'application/json');

        if ($body !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody(new StreamFactory()->createStream(json_encode($body)));
        }

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $this->app->handle($request);
    }

    protected function requestAs(User $user, string $method, string $path, ?array $body = null): ResponseInterface
    {
        $token = JWT::encode(['sub' => $user->getId(), 'exp' => time() + 60], getenv('JWT_SECRET'), 'HS256');

        return $this->request($method, $path, $body, ['Authorization' => "Bearer {$token}"]);
    }

    protected function assertError(int $status_code, string $message, ResponseInterface $response): void
    {
        $this->assertSame($status_code, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame(
            ['status' => 'error', 'message' => $message],
            json_decode((string) $response->getBody(), true)
        );
    }
}
