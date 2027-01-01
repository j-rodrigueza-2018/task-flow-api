<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testItIgnoresCaseAndSurroundingSpaces(): void
    {
        $this->assertSame('test@example.com', new Email(' Test@Example.COM ')->getValue());
    }

    public static function invalidEmails(): array
    {
        return [
            'empty' => [''],
            'without at sign' => ['example.com'],
            'with inner spaces' => ['te st@example.com']
        ];
    }

    #[DataProvider('invalidEmails')]
    public function testItRejectsInvalidEmails(string $email): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The email is not valid.');

        new Email($email);
    }
}
