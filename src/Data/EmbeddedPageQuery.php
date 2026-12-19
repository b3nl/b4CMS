<?php

declare(strict_types=1);

namespace b4CMS\Data;

use InvalidArgumentException;

/**
 * Which embedded pages a host loads into one of its own pages: those in and below a folder of the pages directory.
 */
final readonly class EmbeddedPageQuery
{
    /**
     * Creates the query.
     *
     * @param string $folder The folder relative to the pages directory, e.g. `start` or `start/features`.
     * @throws InvalidArgumentException If the folder is empty or starts or ends with a slash.
     */
    public function __construct(public string $folder)
    {
        if ($folder === '' || trim($folder, '/') !== $folder) {
            throw new InvalidArgumentException(
                "An embedded pages folder lies below the pages directory, without outer slashes; [{$folder}] does not.",
            );
        }
    }
}
