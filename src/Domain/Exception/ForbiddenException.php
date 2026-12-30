<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * The user does not have permission to perform the action.
 */
final class ForbiddenException extends DomainException {}
