<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\Validator;

use App\Domain\Exception\ValidationException;
use App\Infrastructure\Http\Validator\UuidValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UuidValidatorTest extends TestCase
{
    private const UUID = 'a1b2c3d4-e5f6-7890-abcd-ef1234567890';

    public function testItReturnsTheUuidInLowercase(): void
    {
        $this->assertSame(self::UUID, new UuidValidator()->validate(self::UUID, 'board_id'));
        $this->assertSame(self::UUID, new UuidValidator()->validate(strtoupper(self::UUID), 'board_id'));
    }

    public static function emptyValues(): array
    {
        return ['missing' => [null], 'empty string' => ['']];
    }

    #[DataProvider('emptyValues')]
    public function testItRejectsEmptyValues(mixed $value): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The board_id cannot be empty.');

        new UuidValidator()->validate($value, 'board_id');
    }

    public static function malformedValues(): array
    {
        return [
            'text' => ['not-a-uuid'],
            'without hyphens' => [str_replace('-', '', self::UUID)],
            'invalid character' => ['g1b2c3d4-e5f6-7890-abcd-ef1234567890'],
            'trailing line break' => [self::UUID . "\n"],
            'trailing null byte' => [self::UUID . "\0"],
            'number' => [123],
            'array' => [[self::UUID]],
        ];
    }

    #[DataProvider('malformedValues')]
    public function testItRejectsMalformedValues(mixed $value): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The board_id must be a valid UUID.');

        new UuidValidator()->validate($value, 'board_id');
    }

    public function testItRejectsEmptyFieldNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The name of the field cannot be empty.');

        new UuidValidator()->validate(uuid_create(UUID_TYPE_RANDOM), "\u{00A0}");
    }
}
