<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

/**
 * The directory the posts are imported from does not exist; importing it would delete every post.
 */
class ContentDirectoryNotFoundException extends ImportException
{
    /**
     * Creates the exception for the given directory.
     *
     * @param string $directory
     *
     * @return self
     */
    public static function forDirectory(string $directory): self
    {
        return new self("The content directory [{$directory}] does not exist.");
    }
}
