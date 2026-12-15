<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use InvalidArgumentException;

/**
 * A view key that b4CMS does not know was asked for or configured in `b4cms.views`.
 */
class UnknownViewKeyException extends InvalidArgumentException
{
    /**
     * Creates the exception for the key and lists the keys b4CMS knows.
     *
     * @param string $key
     * @param string[] $knownKeys
     *
     * @return self
     */
    public static function forKey(string $key, array $knownKeys): self
    {
        return new self(sprintf('b4CMS has no view key "%s"; the keys are: %s', $key, implode(', ', $knownKeys)));
    }
}
