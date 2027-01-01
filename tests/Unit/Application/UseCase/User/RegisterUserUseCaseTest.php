<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\User;

use App\Application\UseCase\User\RegisterUserUseCase;
use App\Domain\Entity\User;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\UserRepository;
use App\Domain\ValueObject\Email;
use Override;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class RegisterUserUseCaseTest extends TestCase
{
    private UserRepository&MockObject $user_repository_mock;
    private RegisterUserUseCase $use_case;

    #[Override]
    protected function setUp(): void
    {
        $this->user_repository_mock = $this->createMock(UserRepository::class);
        $this->use_case = new RegisterUserUseCase($this->user_repository_mock);
    }

    public function testItThrowsExceptionIfPasswordIsTooShort(): void
    {
        $this->user_repository_mock
            ->expects($this->never())
            ->method('findByEmail');

        try {
            $this->use_case->execute('nickname', 'test@example.com', 'peña123');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertEquals('The password must be at least 8 characters long.', $exception->getMessage());
        }
    }

    #[DataProvider('tooLongPasswords')]
    public function testItThrowsExceptionIfPasswordIsTooLong(string $password): void
    {
        $this->user_repository_mock
            ->expects($this->never())
            ->method('save');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The password must not be longer than 72 bytes.');

        $this->use_case->execute('nickname', 'test@example.com', $password);
    }

    public static function tooLongPasswords(): array
    {
        return [
            '73 characters of one byte' => [str_repeat('a', 73)],
            '37 characters of two bytes' => [str_repeat('ñ', 37)]
        ];
    }

    public function testItAcceptsAPasswordOf72Bytes(): void
    {
        $this->user_repository_mock
            ->expects($this->once())
            ->method('save');

        $this->use_case->execute('nickname', 'test@example.com', str_repeat('ñ', 36));
    }

    public function testItThrowsExceptionIfEmailAlreadyExists(): void
    {
        $dummy_user = new User(
            id: uuid_create(UUID_TYPE_RANDOM),
            nickname: 'nickname',
            email: new Email('test@example.com'),
            password_hash: 'hash_password',
            created_at: new \DateTimeImmutable(),
            updated_at: new \DateTimeImmutable()
        );

        $this->user_repository_mock
            ->expects($this->once())
            ->method('findByEmail')
            ->with(new Email('test@example.com'))
            ->willReturn($dummy_user);

        try {
            $this->use_case->execute('nickname', 'test@example.com', 'password123');
            $this->fail('Expected ConflictException was not thrown.');
        } catch (ConflictException $exception) {
            $this->assertEquals('A user with this email already exists.', $exception->getMessage());
        }
    }

    public function testItRegistersAUserSuccessfully(): void
    {
        $this->user_repository_mock
            ->expects($this->once())
            ->method('findByEmail')
            ->with(new Email('test@example.com'))
            ->willReturn(null);

        $this->user_repository_mock
            ->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(User::class));

        $this->use_case->execute('nickname', 'test@example.com', 'password123');
    }
}
