<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use InvalidArgumentException;

/**
 * `b4cms.renderer` does not name a `PageRenderer`.
 */
class InvalidRendererException extends InvalidArgumentException
{
    /**
     * Creates the exception for the configured class that is no page renderer.
     *
     * @param string $class
     *
     * @return self
     */
    public static function forClass(string $class): self
    {
        return new self(sprintf('b4cms.renderer must name a b4CMS\\Contracts\\PageRenderer, "%s" given', $class));
    }
}
