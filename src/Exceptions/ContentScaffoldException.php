<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use RuntimeException;

/**
 * `cms:new-post` or `cms:new-page` cannot write the scaffold of a content file; no file is written or changed.
 */
class ContentScaffoldException extends RuntimeException
{
    public static function forExistingFile(string $path): self
    {
        return new self("The file [{$path}] already exists; it is left as it is.");
    }

    public static function forFolderWithoutSlug(string $folder): self
    {
        return new self("The folder [{$folder}] has no letter or digit left for a folder name.");
    }

    public static function forTitleWithoutSlug(string $title): self
    {
        return new self("The title [{$title}] has no letter or digit left for the file name.");
    }
}
