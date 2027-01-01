<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ValidationException;

/**
 * A valid email address, always in lowercase and without surrounding spaces.
 */
final class Email
{
    private readonly string $value;

    /**
     * Creates a new Email value object after validating the provided string.
     * 
     * @param string $value The email as written by the user.
     *
     * @throws ValidationException If the email is not valid.
     */
    public function __construct(string $value)
    {
        $value = mb_strtolower(mb_trim($value));

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('The email is not valid.');
        }

        $this->value = $value;
    }

    /**
     * Returns the email address as a string.
     * 
     * @return string The email address.
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
