<?php

declare(strict_types=1);

namespace b4CMS\Repositories;

use b4CMS\Models\{Post, Tag};
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\{Builder, Collection};

/**
 * The queries for posts.
 */
class PostRepository
{
    /**
     * The columns a list of posts needs (no Markdown or HTML body).
     */
    private const array LIST_COLUMNS = [
        'id',
        'slug',
        'title',
        'description',
        'author',
        'featured',
        'published_at',
        'modified_at',
    ];

    /**
     * Limits a query to the listed posts with the columns of a list and their tags, newest first.
     *
     * The tags are loaded with the list: a list page shows (or serializes) the tags of every post.
     *
     * @param Builder $query
     * @phpstan-param Builder<Post> $query
     *
     * @return void
     */
    private function constrainToPublishedList(Builder $query): void
    {
        $query->select(self::LIST_COLUMNS)->with('tags')->published()->newestFirst();
    }

    /**
     * Returns the number of listed posts.
     *
     * @return int
     */
    public function countPublished(): int
    {
        return Post::query()->published()->count();
    }

    /**
     * Deletes every post whose slug is not given, and returns how many were deleted.
     *
     * @param string[] $slugs
     *
     * @return int
     */
    public function deleteAllExcept(array $slugs): int
    {
        $deleted = 0;

        Post::query()->whereNotIn('slug', $slugs)->each(function (Post $post) use (&$deleted): void {
            $post->delete();
            $deleted++;
        });

        return $deleted;
    }

    /**
     * Finds a post by its slug, whether it is listed or not.
     *
     * @param string $slug
     *
     * @return Post|null
     */
    public function findBySlug(string $slug): ?Post
    {
        return Post::query()->where('slug', $slug)->first();
    }

    /**
     * Finds a listed post by its slug, with its tags.
     *
     * @param string $slug
     *
     * @return Post|null
     */
    public function findPublishedBySlug(string $slug): ?Post
    {
        return Post::query()->published()->with('tags')->where('slug', $slug)->first();
    }

    /**
     * Returns the listed, featured posts, newest first.
     *
     * @return Collection<int, Post>
     */
    public function getFeatured(): Collection
    {
        return $this->getPublishedListQuery()->where('featured', true)->get();
    }

    /**
     * Returns every listed post, newest first.
     *
     * @return Collection<int, Post>
     */
    public function getPublished(): Collection
    {
        return $this->getPublishedListQuery()->get();
    }

    /**
     * Returns every listed post with the columns of a list and its Markdown body, newest first.
     *
     * @return Collection<int, Post>
     */
    public function getPublishedForSearch(): Collection
    {
        return $this->getPublishedListQuery()->addSelect('body')->get();
    }

    /**
     * Returns the query of the listed posts with the columns of a list, newest first.
     *
     * @return Builder<Post>
     */
    private function getPublishedListQuery(): Builder
    {
        $query = Post::query();
        $this->constrainToPublishedList($query);

        return $query;
    }

    /**
     * Returns the newest listed posts, featured ones included.
     *
     * @param int $limit
     *
     * @return Collection<int, Post>
     */
    public function getRecent(int $limit): Collection
    {
        return $this->getPublishedListQuery()->limit($limit)->get();
    }

    /**
     * Returns the newest listed posts that are not featured.
     *
     * @param int $limit
     *
     * @return Collection<int, Post>
     */
    public function getRecentNotFeatured(int $limit): Collection
    {
        return $this->getPublishedListQuery()->where('featured', false)->limit($limit)->get();
    }

    /**
     * Returns the listed posts that share tags with a post, the most shared tags first, then newest first.
     *
     * @param Post $post
     * @param int $limit
     *
     * @return Collection<int, Post>
     */
    public function getRelated(Post $post, int $limit): Collection
    {
        $tagIds = $post->tags()->pluck('b4cms_tags.id')->all();
        $sharesTag = fn (Builder $query): Builder => $query->whereIn('b4cms_tags.id', $tagIds);

        return Post::query()
            ->select(self::LIST_COLUMNS)
            ->published()
            ->whereKeyNot($post->getKey())
            ->whereHas('tags', $sharesTag)
            ->withCount(['tags as shared_tags_count' => $sharesTag])
            ->with('tags')
            ->orderByDesc('shared_tags_count')
            ->newestFirst()
            ->limit($limit)
            ->get();
    }

    /**
     * Has a listable post crossed its listing time in the window (after, until]?
     *
     * @param CarbonImmutable $after
     * @param CarbonImmutable $until
     *
     * @return bool
     */
    public function hasBecomeVisibleBetween(CarbonImmutable $after, CarbonImmutable $until): bool
    {
        return Post::query()->becameVisibleBetween($after, $until)->exists();
    }

    /**
     * Returns a page of the listed posts, newest first.
     *
     * @param int $perPage
     * @param int $page
     *
     * @return LengthAwarePaginator<int, Post>
     */
    public function paginatePublished(int $perPage, int $page): LengthAwarePaginator
    {
        return $this->getPublishedListQuery()->paginate($perPage, self::LIST_COLUMNS, 'page', $page);
    }

    /**
     * Returns a page of the listed posts filed under a tag, newest first.
     *
     * @param Tag $tag
     * @param int $perPage
     * @param int $page
     *
     * @return LengthAwarePaginator<int, Post>
     */
    public function paginatePublishedForTag(Tag $tag, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->getPublishedListQuery()
            ->whereHas('tags', fn (Builder $query): Builder => $query->whereKey($tag->getKey()))
            ->paginate($perPage, self::LIST_COLUMNS, 'page', $page);
    }
}
