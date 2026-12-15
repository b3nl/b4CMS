<?php

declare(strict_types=1);

namespace b4CMS\Listeners;

use b4CMS\Events\ContentImported;
use b4CMS\Services\ResponseCacheService;

/**
 * Empties the response cache after every b4CMS import, also a failed one; visitors' requests fill it again.
 */
class ClearResponseCache
{
    public function __construct(private readonly ResponseCacheService $responseCacheService)
    {
        // just promotions
    }

    public function handle(ContentImported $event): void
    {
        $this->responseCacheService->clear();
    }
}
