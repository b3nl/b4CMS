<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Exceptions\PageOutOfRangeException;
use b4CMS\Models\{Post, Tag};
use b4CMS\Repositories\PostRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\{Collection, ModelNotFoundException};
use Illuminate\Support\Collection as BaseCollection;
use Spatie\Feed\FeedItem;

class PostService
{
    public const int RELATED_POSTS_LIMIT = 3;

    /**
     * The most search results shown.
     */
    public const int SEARCH_LIMIT = 50;

    /**
     * Creates the service.
     *
     * @param PostRepository $postRepository
     * @param DateFormatService $dateFormatService
     * @param PostSearchService $postSearchService
     * @param ContentUrlService $contentUrlService
     */
    public function __construct(
        private readonly PostRepository $postRepository,
        private readonly DateFormatService $dateFormatService,
        private readonly PostSearchService $postSearchService,
        private readonly ContentUrlService $contentUrlService,
    ) {
        // just promotions
    }

    /**
     * Rejects a page beyond the last one; the first page always exists, even without posts.
     *
     * A paginator's last page is at least 1.
     *
     * @param LengthAwarePaginator $paginator
     * @throws PageOutOfRangeException If the page is beyond the last one.
     *
     * @return LengthAwarePaginator<int, Post>
     */
    private function ensurePageExists(LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        if ($paginator->currentPage() > $paginator->lastPage()) {
            throw PageOutOfRangeException::forPage($paginator->currentPage(), $paginator->lastPage());
        }

        return $paginator;
    }

    /**
     * Finds a listed post with its tags.
     *
     * @param string $slug
     *
     * @return Post|null
     */
    public function findPublishedPost(string $slug): ?Post
    {
        return $this->postRepository->findPublishedBySlug($slug);
    }

    /**
     * Returns the listed posts grouped by the year and the month of their publication, newest first.
     *
     * The grouping and order are those of the archives page of the former Astro blog.
     *
     * @return array<int, array<string, list<Post>>> The posts by year and by month name ("März").
     */
    public function getArchive(): array
    {
        $timezone = config()->string('b4cms.timezone');
        $archive = [];

        foreach ($this->postRepository->getPublished()->sortByDesc('published_at') as $post) {
            $year = $post->published_at->setTimezone($timezone)->year;
            $archive[$year][$this->dateFormatService->formatMonth($post->published_at)][] = $post;
        }

        return $archive;
    }

    /**
     * Returns the featured posts of the home page, newest first; none without its featured section.
     *
     * @return Collection<int, Post>
     */
    public function getFeaturedPosts(): Collection
    {
        return $this->hasFeaturedHomeSection() ? $this->postRepository->getFeatured() : Collection::make();
    }

    /**
     * Returns every listed post as an item of the feeds (spatie/laravel-feed), newest first.
     *
     * The item links to the post, summarizes it by its description, is dated by its displayed date and filed under
     * the names of its tags.
     *
     * @return BaseCollection<int, FeedItem>
     */
    public function getFeedItems(): BaseCollection
    {
        return $this->postRepository->getPublished()->toBase()->map(
            fn (Post $post): FeedItem => app(FeedItem::class)
                ->id($this->contentUrlService->getPostUrl($post))
                ->link($this->contentUrlService->getPostUrl($post))
                ->title($post->title)
                ->summary($post->description)
                ->updated($post->getDisplayedAt())
                ->authorName($post->author)
                ->category(...$post->tags->map(fn (Tag $tag): string => $tag->name)->all()),
        );
    }

    /**
     * Returns the last page of a list with the given number of posts (1 without posts).
     *
     * @param int $postCount
     *
     * @return int
     */
    private function getLastPageFor(int $postCount): int
    {
        return max(1, (int) ceil($postCount / $this->getPerPage()));
    }

    /**
     * Returns the last page of the post list of each tag, keyed by tag slug.
     *
     * @param Collection $tags Tags with their count of listed posts (`TagService::getUsedTags()`).
     * @phpstan-param Collection<int, Tag> $tags
     *
     * @return array<string, int>
     */
    public function getLastPagesOfTags(Collection $tags): array
    {
        return $tags
            ->mapWithKeys(fn (Tag $tag): array => [$tag->slug => $this->getLastPageFor($tag->posts_count)])
            ->all();
    }

    /**
     * Returns the last page of the list of all posts (1 without posts).
     *
     * @return int
     */
    public function getLastPostsPage(): int
    {
        return $this->getLastPageFor($this->postRepository->countPublished());
    }

    /**
     * Returns the posts listed before (newer) and after (older) a post.
     *
     * @param Post $post
     *
     * @return array{newer: Post|null, older: Post|null}
     */
    public function getNeighbours(Post $post): array
    {
        $posts = $this->postRepository->getPublished()->values();
        $index = $posts->search(fn (Post $listed): bool => $listed->is($post));

        return [
            'newer' => $index === false ? null : $posts->get($index - 1),
            'older' => $index === false ? null : $posts->get($index + 1),
        ];
    }

    /**
     * Returns the number of posts on a list page.
     *
     * @return int
     */
    private function getPerPage(): int
    {
        return config()->integer('b4cms.posts_per_page');
    }

    /**
     * Returns what the page of a post shows: the post, its Open Graph image, its related posts and its neighbours.
     *
     * @param Post $post
     *
     * @return array{
     *     post: Post,
     *     ogImage: string|null,
     *     relatedPosts: Collection<int, Post>,
     *     newer: Post|null,
     *     older: Post|null,
     * }
     */
    public function getPostPageData(Post $post): array
    {
        return [
            'post' => $post,
            'ogImage' => $this->contentUrlService->getPostOgImageUrl($post),
            'relatedPosts' => $this->getRelatedPosts($post),
            ...$this->getNeighbours($post),
        ];
    }

    /**
     * Returns a page of the listed posts, newest first.
     *
     * @param int $page
     * @throws PageOutOfRangeException If the page is beyond the last one.
     *
     * @return LengthAwarePaginator<int, Post>
     */
    public function getPostsPage(int $page): LengthAwarePaginator
    {
        return $this->ensurePageExists(
            $this->postRepository->paginatePublished($this->getPerPage(), $page),
        );
    }

    /**
     * Returns a page of the listed posts filed under a tag, newest first.
     *
     * @throws PageOutOfRangeException If the page is beyond the last one.
     *
     * @param Tag $tag
     * @param int $page
     *
     * @return LengthAwarePaginator<int, Post>
     */
    public function getPostsPageForTag(Tag $tag, int $page): LengthAwarePaginator
    {
        return $this->ensurePageExists(
            $this->postRepository->paginatePublishedForTag($tag, $this->getPerPage(), $page),
        );
    }

    /**
     * Returns a listed post with its tags.
     *
     * @param string $slug
     * @throws ModelNotFoundException If no listed post has the slug.
     *
     * @return Post
     */
    public function getPublishedPost(string $slug): Post
    {
        return $this->findPublishedPost($slug)
            ?? throw (new ModelNotFoundException())->setModel(Post::class, [$slug]);
    }

    /**
     * Returns the listed post whose kebab-cased title is given.
     *
     * The former Astro blog named the Open Graph image of a post `/{kebab-cased title}.png`.
     *
     * @param string $titleSlug
     * @throws ModelNotFoundException If no listed post has the title.
     *
     * @return Post
     */
    public function getPublishedPostByTitleSlug(string $titleSlug): Post
    {
        return $this->postRepository->getPublished()
            ->first(fn (Post $post): bool => $this->contentUrlService->getTitleSlug($post) === $titleSlug)
            ?? throw (new ModelNotFoundException())->setModel(Post::class, [$titleSlug]);
    }

    /**
     * Returns every listed post, newest first.
     *
     * @return Collection<int, Post>
     */
    public function getPublishedPosts(): Collection
    {
        return $this->postRepository->getPublished();
    }

    /**
     * Returns the newest posts of the home page: the not featured ones, or all without its featured section.
     *
     * @return Collection<int, Post>
     */
    public function getRecentPosts(): Collection
    {
        $limit = config()->integer('b4cms.posts_per_index');

        return $this->hasFeaturedHomeSection()
            ? $this->postRepository->getRecentNotFeatured($limit)
            : $this->postRepository->getRecent($limit);
    }

    /**
     * Returns the listed posts that share the most tags with a post.
     *
     * @param Post $post
     *
     * @return Collection<int, Post>
     */
    public function getRelatedPosts(Post $post): Collection
    {
        return $this->postRepository->getRelated($post, self::RELATED_POSTS_LIMIT);
    }

    /**
     * Does the home page list the featured posts apart, above the recent ones?
     *
     * @return bool
     */
    private function hasFeaturedHomeSection(): bool
    {
        return config()->boolean('b4cms.home_featured_posts');
    }

    /**
     * Searches the listed posts (see PostSearchService), newest first; an empty term finds nothing.
     *
     * @param string $term
     *
     * @return Collection<int, Post>
     */
    public function searchPosts(string $term): Collection
    {
        $term = trim($term);

        return $term === ''
            ? app(Collection::class)
            : $this->postSearchService
                ->filterMatching($this->postRepository->getPublishedForSearch(), $term)
                ->take(self::SEARCH_LIMIT);
    }
}
