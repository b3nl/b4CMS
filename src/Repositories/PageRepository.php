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

    /**
     * Returns the listed page of the slug, with its expanded page; embedded pages have no route and are never found.
     *
     * @param string $slug
     *
     * @return Page|null
     */
    public function findPublishedBySlug(string $slug): ?Page
    {
        return Page::query()
            ->published()
            ->with('expandedPage')
            ->where('embedded', false)
            ->where('slug', $slug)
            ->first();
    }

    /**
     * Returns every listed page, ordered by slug, with their expanded pages; embedded pages are not listed.
     *
     * @return Collection<int, Page>
     */
    public function getPublished(): Collection
    {
        return Page::query()
            ->published()
            ->with('expandedPage')
            ->where('embedded', false)
            ->orderBy('slug')
            ->get();
    }

    /**
     * Returns the published embedded pages whose file lies in or below the folder, ordered by their file names.
     *
     * @param string $folder The folder relative to the pages directory, without outer slashes.
     *
     * @return Collection<int, Page>
     */
    public function getPublishedEmbedded(string $folder): Collection
    {
        $prefix = "{$folder}/";

        return Page::query()
            ->published()
            ->with('expandedPage')
            ->where('embedded', true)
            ->whereRaw('substr(source_file, 1, ?) = ?', [mb_strlen($prefix), $prefix])
            ->orderBy('source_file')
            ->get();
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
