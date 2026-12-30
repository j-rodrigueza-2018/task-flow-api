<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use InvalidArgumentException;

/**
 * The given data does not meet the domain rules.
 */
final class ValidationException extends InvalidArgumentException {}
