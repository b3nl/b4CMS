<?php

declare(strict_types=1);

namespace b4CMS\Data;

use b4CMS\Enums\ContentType;

/**
 * A directory the Markdown content of one type is imported from.
 */
final readonly class ContentDirectory
{
    public function __construct(public ContentType $type, public string $path)
    {
        // just promotions
    }
}
