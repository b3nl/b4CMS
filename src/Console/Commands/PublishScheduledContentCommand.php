<?php

declare(strict_types=1);

namespace b4CMS\Console\Commands;

use b4CMS\Services\ResponseCacheService;
use Illuminate\Console\Command;
use Override;

/**
 * Empties the response cache when scheduled posts or pages became visible since its last clear; runs every minute.
 */
class PublishScheduledContentCommand extends Command
{
    #[Override]
    protected $aliases = ['cms:publish-scheduled'];

    #[Override]
    protected $description = 'Empty the response cache if scheduled posts or pages became visible '
        . '(cms:publish-scheduled is deprecated, use b4cms:publish-scheduled)';

    #[Override]
    protected $signature = 'b4cms:publish-scheduled';

    public function handle(ResponseCacheService $responseCacheService): int
    {
        $this->info(
            $responseCacheService->clearIfContentBecameVisible()
                ? 'Emptied the response cache.'
                : 'Nothing became visible.',
        );

        return self::SUCCESS;
    }
}
