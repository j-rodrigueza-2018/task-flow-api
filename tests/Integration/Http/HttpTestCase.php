<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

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
    private App $app;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app = require __DIR__ . '/../../../config/app.php';
        $this->app->getContainer()->set(PDO::class, $this->pdo);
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
}
