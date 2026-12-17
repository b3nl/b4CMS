<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use InvalidArgumentException;

/**
 * A service tagged for b4CMS is not of the kind the tag needs.
 */
class InvalidTaggedServiceException extends InvalidArgumentException
{
    /**
     * Creates the exception for the tag, the tagged service and the interface it must implement.
     *
     * @param string $tag
     * @param string $service
     * @param string $interface
     *
     * @return self
     */
    public static function forTag(string $tag, string $service, string $interface): self
    {
        return new self(sprintf('%s is tagged %s but does not implement %s', $service, $tag, $interface));
    }
}
