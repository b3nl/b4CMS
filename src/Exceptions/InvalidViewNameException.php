<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use InvalidArgumentException;

/**
 * The override of a view key in `b4cms.views` is not a view name.
 */
class InvalidViewNameException extends InvalidArgumentException
{
    /**
     * Creates the exception for the key whose override is not a string.
     *
     * @param string $key
     *
     * @return self
     */
    public static function forKey(string $key): self
    {
        return new self(sprintf('The override of the b4CMS view key "%s" in b4cms.views must be a view name', $key));
    }
}
