<?php

declare(strict_types=1);

namespace b4CMS\Repositories;

use b4CMS\Models\Page;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class PageRepository
{
    /**
     * Deletes every page whose slug is not given, and returns how many were deleted.
     *
     * @param string[] $slugs
     *
     * @return int
     */
    public function deleteAllExcept(array $slugs): int
    {
        return Page::query()->whereNotIn('slug', $slugs)->toBase()->delete();
    }

    public function findBySlug(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->first();
    }

    public function findPublishedBySlug(string $slug): ?Page
    {
        return Page::query()->published()->where('slug', $slug)->first();
    }

    /**
     * Returns every listed page, ordered by slug.
     *
     * @return Collection<int, Page>
     */
    public function getPublished(): Collection
    {
        return Page::query()->published()->orderBy('slug')->get();
    }

    /**
     * Has a listable page crossed its listing time in the window (after, until]?
     *
     * @param CarbonImmutable $after
     * @param CarbonImmutable $until
     *
     * @return bool
     */
    public function hasBecomeVisibleBetween(CarbonImmutable $after, CarbonImmutable $until): bool
    {
        return Page::query()->becameVisibleBetween($after, $until)->exists();
    }
}
