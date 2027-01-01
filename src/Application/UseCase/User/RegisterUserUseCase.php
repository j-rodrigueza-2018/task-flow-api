<?php

declare(strict_types=1);

namespace App\Application\UseCase\User;

use App\Domain\Entity\User;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\UserRepository;
use App\Domain\ValueObject\Email;

final class RegisterUserUseCase
{
    // In bytes: bcrypt ignores the rest of a longer password
    private const int MAX_PASSWORD_BYTES = 72;

    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function execute(string $nickname, string $email, string $password): void
    {
        if (mb_strlen($password) < 8) {
            throw new ValidationException('The password must be at least 8 characters long.');
        }

        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            throw new ValidationException('The password must not be longer than 72 bytes.');
        }

        $user_email = new Email($email);

        $existing_user = $this->userRepository->findByEmail($user_email);
        if ($existing_user !== null) {
            throw new ConflictException('A user with this email already exists.');
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $id = uuid_create(UUID_TYPE_RANDOM);
        $current_date = new \DateTimeImmutable();

        $user = new User(
            $id,
            $nickname,
            $user_email,
            $password_hash,
            $current_date,
            $current_date
        );

        $this->userRepository->save($user);
    }
}
