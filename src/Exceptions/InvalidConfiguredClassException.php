<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use InvalidArgumentException;

/**
 * A config key of b4CMS does not name a class of the kind it needs.
 */
class InvalidConfiguredClassException extends InvalidArgumentException
{
    /**
     * Creates the exception for the config key and the kind of class it must name.
     *
     * @param string $key
     * @param string $kind
     *
     * @return self
     */
    public static function forKey(string $key, string $kind): self
    {
        return new self(sprintf('%s must name a %s', $key, $kind));
    }
}
