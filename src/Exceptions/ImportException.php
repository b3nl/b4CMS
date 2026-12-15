<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use RuntimeException;

/**
 * The content cannot be imported; the database is left as it was.
 */
class ImportException extends RuntimeException
{
}
