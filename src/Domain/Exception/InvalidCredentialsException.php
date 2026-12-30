<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * The email or the password is not correct.
 */
final class InvalidCredentialsException extends DomainException {}
