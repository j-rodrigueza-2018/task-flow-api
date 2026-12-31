<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\Validator;

use App\Domain\Exception\ValidationException;
use App\Infrastructure\Http\Validator\StringValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StringValidatorTest extends TestCase
{
    public function testItReturnsTheSameText(): void
    {
        $this->assertSame('', new StringValidator()->validate('', 'title'));
        $this->assertSame('Diseño', new StringValidator()->validate('Diseño', 'title'));
    }

    public static function invalidTexts(): array
    {
        return [
            'null' => [null, 'The title must be a string.'],
            'number' => [123, 'The title must be a string.'],
            'boolean' => [true, 'The title must be a string.'],
            'array' => [['text'], 'The title must be a string.'],
            'null byte' => ["text\0", 'The title contains invalid characters.'],
            'invalid UTF-8' => ["\xFF", 'The title contains invalid characters.'],
        ];
    }

    #[DataProvider('invalidTexts')]
    public function testItRejectsInvalidTexts(mixed $value, string $message): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs($message);

        new StringValidator()->validate($value, 'title');
    }

    public function testItRejectsEmptyFieldNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The name of the field cannot be empty.');

        new StringValidator()->validate('text', "\u{00A0}");
    }
}
