<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Exception\HttpUnauthorizedException;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $jwt_secret
    ) {}

    public function process(Request $request, RequestHandler $request_handler): Response
    {
        $auth_header = $request->getHeaderLine('Authorization');

        if (!$auth_header || !preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            throw new HttpUnauthorizedException($request, 'Token missing or malformed.');
        }

        $token = $matches[1];
        
        try {
            $decoded_token = JWT::decode($token, new Key($this->jwt_secret, 'HS256'));
            $request = $request->withAttribute('jwt_payload', $decoded_token);
        } catch (\Exception) {
            throw new HttpUnauthorizedException($request, 'Invalid or expired token.');
        }

        return $request_handler->handle($request);
    }
}
