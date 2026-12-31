<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use RuntimeException;
use SensitiveParameter;

final class JwtSecretValidator
{
    // HS256 needs a key of at least 256 bits
    private const MIN_LENGTH = 32;

    // The value of .env.example, which anyone can read in the repository
    private const EXAMPLE_SECRET = 'change_this_to_a_strong_random_secret';

    /**
     * Validates the secret used to sign the tokens.
     *
     * @param string|false $secret The value of the environment variable, or false if it is missing.
     *
     * @return string The same secret.
     *
     * @throws RuntimeException If the secret is missing, too short or the example one.
     */
    public function validate(#[SensitiveParameter] string|false $secret): string
    {
        if ($secret === false || $secret === '') {
            throw new RuntimeException('JWT_SECRET is missing.');
        }

        if (strlen($secret) < self::MIN_LENGTH) {
            throw new RuntimeException('The length of JWT_SECRET is not valid.');
        }

        if ($secret === self::EXAMPLE_SECRET) {
            throw new RuntimeException('JWT_SECRET still has the value of .env.example.');
        }

        return $secret;
    }
}
