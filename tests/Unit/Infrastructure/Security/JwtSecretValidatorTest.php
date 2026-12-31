<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Security;

use App\Infrastructure\Security\JwtSecretValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class JwtSecretValidatorTest extends TestCase
{
    public function testItReturnsTheSameSecret(): void
    {
        $secret = str_repeat('a', 32);

        $this->assertSame($secret, new JwtSecretValidator()->validate($secret));
    }

    public static function unsafeSecrets(): array
    {
        preg_match('/^JWT_SECRET=(.*)$/m', file_get_contents(__DIR__ . '/../../../../.env.example'), $matches);

        return [
            'missing' => [false, 'JWT_SECRET is missing.'],
            'empty' => ['', 'JWT_SECRET is missing.'],
            'too short' => [str_repeat('a', 31), 'The length of JWT_SECRET is not valid.'],
            'example' => [$matches[1], 'JWT_SECRET still has the value of .env.example.'],
        ];
    }

    #[DataProvider('unsafeSecrets')]
    public function testItRejectsUnsafeSecrets(string|false $secret, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs($message);

        new JwtSecretValidator()->validate($secret);
    }
}
