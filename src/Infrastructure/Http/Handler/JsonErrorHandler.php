<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Handler;

use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Handlers\ErrorHandler;

/**
 * Turns any exception into a JSON response with the status code that corresponds to it.
 */
final class JsonErrorHandler extends ErrorHandler
{
    #[Override]
    protected function determineStatusCode(): int
    {
        return match (true) {
            $this->exception instanceof ValidationException => 400,
            $this->exception instanceof InvalidCredentialsException => 401,
            $this->exception instanceof ForbiddenException => 403,
            $this->exception instanceof NotFoundException => 404,
            $this->exception instanceof ConflictException => 409,
            $this->exception instanceof HttpException => $this->exception->getCode(),
            default => 500,
        };
    }

    /**
     * Only logs server errors, since the rest are caused by the client.
     */
    #[Override]
    protected function writeToErrorLog(): void
    {
        if ($this->statusCode >= 500) {
            parent::writeToErrorLog();
        }
    }

    #[Override]
    protected function respond(): ResponseInterface
    {
        $is_server_error = $this->statusCode >= 500;

        $payload = [
            'status' => 'error',
            'message' => $is_server_error ? 'Internal server error.' : $this->exception->getMessage(),
        ];

        if ($is_server_error && $this->displayErrorDetails) {
            $payload['exception'] = [
                'type' => $this->exception::class,
                'message' => $this->exception->getMessage(),
                'file' => $this->exception->getFile(),
                'line' => $this->exception->getLine(),
            ];
        }

        $response = $this->responseFactory
            ->createResponse($this->statusCode)
            ->withHeader('Content-Type', 'application/json');

        if ($this->exception instanceof HttpMethodNotAllowedException) {
            $response = $response->withHeader('Allow', implode(', ', $this->exception->getAllowedMethods()));
        }

        $response->getBody()->write(json_encode($payload));

        return $response;
    }
}
