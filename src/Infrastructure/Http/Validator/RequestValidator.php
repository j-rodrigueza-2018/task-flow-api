<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Validator;

use App\Domain\Exception\ValidationException;

/**
 * Validates the values that arrive in a request before they reach the use cases.
 */
final class RequestValidator
{
    private const UUID_LENGTH = 36;

    /**
     * Validates a UUID and returns it in lowercase, as PostgreSQL does.
     *
     * @param mixed $value The value received in the path or in the body.
     * @param string $name The name of the field, used in the error message.
     *
     * @return string The normalized UUID.
     *
     * @throws ValidationException If the value is empty or is not a valid UUID.
     */
    public static function uuid(mixed $value, string $name): string
    {
        if ($value === null || $value === '') {
            throw new ValidationException("The {$name} cannot be empty.");
        }

        // uuid_is_valid() ignores whatever follows a null byte, so the length has to be checked too
        if (!is_string($value) || strlen($value) !== self::UUID_LENGTH || !uuid_is_valid($value)) {
            throw new ValidationException("The {$name} must be a valid UUID.");
        }

        return strtolower($value);
    }
}
