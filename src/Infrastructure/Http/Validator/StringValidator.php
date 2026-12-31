<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Validator;

use App\Domain\Exception\ValidationException;
use InvalidArgumentException;

final class StringValidator
{
    /**
     * Validates that a value is a text that can be stored in the database.
     *
     * @param mixed $value The value received in the body.
     * @param string $name The name of the field, used in the error message.
     *
     * @return string The same text.
     *
     * @throws ValidationException If the value is not a string or contains invalid characters.
     * @throws InvalidArgumentException If the name of the field is empty, which is a mistake in our code.
     */
    public function validate(mixed $value, string $name): string
    {
        if (mb_trim($name) === '') {
            throw new InvalidArgumentException('The name of the field cannot be empty.');
        }

        if (!is_string($value)) {
            throw new ValidationException("The {$name} must be a string.");
        }

        // PostgreSQL rejects null bytes and text that is not valid UTF-8
        if (str_contains($value, "\0") || !mb_check_encoding($value, 'UTF-8')) {
            throw new ValidationException("The {$name} contains invalid characters.");
        }

        return $value;
    }
}
