<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Repositories\{PageRepository, PostRepository};
use Carbon\CarbonImmutable;

/**
 * Tells a host when scheduled posts and pages became visible, so it can empty what it cached before.
 */
class ContentVisibilityService
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly PostRepository $postRepository,
    ) {
        // just promotions
    }

    /**
     * Has a listable post or page crossed its listing time in the window (after, until]?
     *
     * @param CarbonImmutable $after
     * @param CarbonImmutable $until
     *
     * @return bool
     */
    public function hasContentBecomeVisibleBetween(CarbonImmutable $after, CarbonImmutable $until): bool
    {
        return $this->postRepository->hasBecomeVisibleBetween($after, $until)
            || $this->pageRepository->hasBecomeVisibleBetween($after, $until);
    }
}
