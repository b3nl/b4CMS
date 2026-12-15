<?php

declare(strict_types=1);

namespace b4CMS\Events;

use Carbon\CarbonImmutable;

/**
 * The response cache was emptied, by an import or because scheduled content became visible.
 *
 * A host listens to empty what it built on top of the cached pages, such as a CDN or a proxy.
 */
final readonly class ResponseCacheCleared
{
    public function __construct(public CarbonImmutable $clearedAt)
    {
        // just promotions
    }
}
