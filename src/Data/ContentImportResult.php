<?php

declare(strict_types=1);

namespace b4CMS\Data;

use b4CMS\Enums\ContentType;
use InvalidArgumentException;
use OutOfBoundsException;

/**
 * How an import changed the content of each imported type in the database.
 */
final readonly class ContentImportResult
{
    /**
     * Creates the result and rejects a key that names no content type.
     *
     * @param ImportResult[] $results The results, keyed by the value of their content type.
     * @phpstan-param array<string, ImportResult> $results
     * @throws InvalidArgumentException If a key names no content type.
     */
    public function __construct(private array $results)
    {
        foreach (array_keys($results) as $type) {
            if (!(ContentType::tryFrom($type) instanceof ContentType)) {
                throw new InvalidArgumentException("The import result [{$type}] names no content type.");
            }
        }
    }

    /**
     * Returns how the import changed the content of a type.
     *
     * @param ContentType $type
     * @throws OutOfBoundsException If the type was not imported.
     *
     * @return ImportResult
     */
    public function getResult(ContentType $type): ImportResult
    {
        return $this->results[$type->value]
            ?? throw new OutOfBoundsException("The import did not import the {$type->getPluralName()}.");
    }
}
