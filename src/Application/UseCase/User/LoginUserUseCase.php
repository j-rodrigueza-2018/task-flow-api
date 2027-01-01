<?php

declare(strict_types=1);

namespace App\Application\UseCase\User;

use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Repository\UserRepository;
use App\Domain\ValueObject\Email;
use Firebase\JWT\JWT;

final class LoginUserUseCase
{
    public function __construct(
        private readonly UserRepository $user_repository,
        private readonly string $jwt_secret
    ) {}

    public function execute(string $email, string $password): string {
        $user = $this->user_repository->findByEmail(new Email($email));

        if ($user === null) {
            // Takes as long as checking a password, so the response time does not reveal which emails are registered
            password_hash($password, PASSWORD_BCRYPT);

            throw new InvalidCredentialsException('Invalid email or password.');
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            throw new InvalidCredentialsException('Invalid email or password.');
        }

        $issued_at = time();
        $expiration_time = $issued_at + 3600; // Token valid for 1 hour

        $payload = [
            'sub' => $user->getId(),
            'email' => $user->getEmail()->getValue(),
            'iat' => $issued_at,
            'exp' => $expiration_time
        ];

        return JWT::encode($payload, $this->jwt_secret, 'HS256');
    }
}
