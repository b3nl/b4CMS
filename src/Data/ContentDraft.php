<?php

declare(strict_types=1);

namespace b4CMS\Data;

/**
 * A scaffolded post or page: the file it was written to and the slug it is served under once published.
 */
final readonly class ContentDraft
{
    public function __construct(public string $path, public string $slug)
    {
        // just promotions
    }
}
