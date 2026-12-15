<?php

declare(strict_types=1);

namespace b4CMS\Data;

use InvalidArgumentException;

/**
 * How an import changed the posts or the pages in the database.
 */
final readonly class ImportResult
{
    /**
     * Creates the result and rejects negative counts.
     *
     * @throws InvalidArgumentException If a count is negative.
     *
     * @param int $created
     * @param int $updated
     * @param int $unchanged
     * @param int $deleted
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $unchanged,
        public int $deleted,
    ) {
        if (min($created, $updated, $unchanged, $deleted) < 0) {
            throw new InvalidArgumentException('The counts of an import cannot be negative.');
        }
    }

    /**
     * Returns the number of documents the content directory holds.
     *
     * @return int
     */
    public function getImportedCount(): int
    {
        return $this->created + $this->updated + $this->unchanged;
    }
}
