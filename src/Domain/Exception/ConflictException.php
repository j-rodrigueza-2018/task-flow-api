<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * The action is not compatible with the current state of the resource.
 */
final class ConflictException extends DomainException {}
