<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Entity;

use App\Domain\Entity\User;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Email;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public static function blankNicknames(): array
    {
        return [
            'empty' => [''],
            'spaces' => [str_repeat(' ', 10)],
            'non-breaking spaces' => [str_repeat("\u{00A0}", 10)],
        ];
    }

    #[DataProvider('blankNicknames')]
    public function testItRejectsBlankNicknames(string $nickname): void
    {
        $now = new DateTimeImmutable();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The nickname cannot be empty.');

        new User(uuid_create(UUID_TYPE_RANDOM), $nickname, new Email('test@example.com'), 'password_hash', $now, $now);
    }
}
