<?php

declare(strict_types=1);

namespace b4CMS\Repositories;

use b4CMS\Models\{Post, Tag};
use Illuminate\Database\Eloquent\{Builder, Collection};

/**
 * The queries for tags.
 */
class TagRepository
{
    /**
     * Limits a query of posts to the listed ones.
     *
     * @param Builder $query
     * @phpstan-param Builder<Post> $query
     *
     * @return void
     */
    private function constrainToPublishedPosts(Builder $query): void
    {
        $query->published();
    }

    /**
     * Deletes the tags no post is filed under, and returns how many were deleted.
     *
     * @return int
     */
    public function deleteUnused(): int
    {
        $unused = Tag::query()->whereDoesntHave('posts');
        $count = $unused->count();
        $unused->delete();

        return $count;
    }

    /**
     * Finds a tag by its slug if a listed post is filed under it.
     *
     * @param string $slug
     *
     * @return Tag|null
     */
    public function findUsedBySlug(string $slug): ?Tag
    {
        return $this->getUsedQuery()->where('slug', $slug)->first();
    }

    /**
     * Returns the ids of the given tags, creating the missing ones.
     *
     * @param string[] $tags The tag names, keyed by their slugs.
     *
     * @return int[]
     */
    public function getIdsCreatingMissing(array $tags): array
    {
        $ids = Tag::query()
            ->whereIn('slug', array_keys($tags))
            ->get()
            ->mapWithKeys(fn (Tag $tag): array => [$tag->slug => $tag->id])
            ->all();

        foreach ($tags as $slug => $name) {
            $ids[$slug] ??= Tag::query()->create(['name' => $name, 'slug' => $slug])->id;
        }

        return array_values($ids);
    }

    /**
     * Returns the tags listed posts are filed under, ordered by slug.
     *
     * @return Collection<int, Tag>
     */
    public function getUsed(): Collection
    {
        return $this->getUsedQuery()->get();
    }

    /**
     * Returns the query of the tags listed posts are filed under, with the count of those posts, ordered by slug.
     *
     * @return Builder<Tag>
     */
    private function getUsedQuery(): Builder
    {
        return Tag::query()
            ->whereHas('posts', fn (Builder $query): Builder => $query->published())
            ->withCount(['posts' => $this->constrainToPublishedPosts(...)])
            ->orderBy('slug');
    }
}
