<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * The requested resource does not exist.
 */
final class NotFoundException extends DomainException {}
