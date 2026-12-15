<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use RuntimeException;

/**
 * A page passes a value the JSON serializer has no plain-array form for.
 */
class UnsupportedPageDataException extends RuntimeException
{
    /**
     * Creates the exception for the type of the value.
     *
     * @param string $type
     *
     * @return self
     */
    public static function forType(string $type): self
    {
        return new self("The page data of type [{$type}] cannot be serialized to a plain array.");
    }
}
