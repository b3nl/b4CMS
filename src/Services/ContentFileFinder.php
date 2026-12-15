<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\ContentDirectory;
use b4CMS\Exceptions\ContentDirectoryNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Finds the Markdown files of a content directory: in its sub-folders too for a nestable type (pages).
 */
class ContentFileFinder
{
    public function __construct(private readonly Filesystem $filesystem)
    {
        // just promotions
    }

    /**
     * Returns the `*.md` files of a directory, sorted by their path relative to it; hidden files are left out.
     *
     * @param ContentDirectory $directory
     * @throws ContentDirectoryNotFoundException If the directory does not exist.
     *
     * @return list<SplFileInfo>
     */
    public function getFiles(ContentDirectory $directory): array
    {
        $path = $directory->path;

        if (!$this->filesystem->isDirectory($path)) {
            throw ContentDirectoryNotFoundException::forDirectory($path);
        }

        return array_values(array_filter(
            $directory->type->isNestable() ? $this->filesystem->allFiles($path) : $this->filesystem->files($path),
            static fn (SplFileInfo $file): bool => $file->getExtension() === 'md',
        ));
    }
}
