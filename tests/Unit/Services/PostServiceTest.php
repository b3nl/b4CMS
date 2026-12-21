<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Exceptions\PageOutOfRangeException;
use b4CMS\Models\{Post, Tag};
use b4CMS\Services\{PostService, TagService};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Feed\FeedItem;

final class PostServiceTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    private PostService $postService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->postService = app(PostService::class);
    }

    public function testFindPublishedPostReturnsNullWithoutAListedPost(): void
    {
        $draft = Post::factory()->draft()->create();

        self::assertNull($this->postService->findPublishedPost($draft->slug));
        self::assertNull($this->postService->findPublishedPost('unknown'));
    }

    public function testFindPublishedPostReturnsTheListedPostWithItsTags(): void
    {
        $post = Post::factory()->hasTags(1)->create();

        $found = $this->postService->findPublishedPost($post->slug);

        self::assertInstanceOf(Post::class, $found);
        self::assertTrue($found->is($post));
        self::assertTrue($found->relationLoaded('tags'));
    }

    public function testGetArchiveGroupsTheListedPostsByYearAndMonthInTheTimeZoneOfTheBlog(): void
    {
        $march = Post::factory()->create(['published_at' => '2026-03-26 10:00:00']);
        $lateMarch = Post::factory()->create([
            'published_at' => '2026-03-28 10:00:00',
            'modified_at' => '2026-03-28 11:00:00',
        ]);
        $edited = Post::factory()->create([
            'published_at' => '2026-03-27 10:00:00',
            'modified_at' => '2026-05-01 10:00:00',
        ]);
        $newYear = Post::factory()->create(['published_at' => '2024-12-31 23:30:00']);
        $december = Post::factory()->create(['published_at' => '2024-12-01 10:00:00']);
        Post::factory()->draft()->create(['published_at' => '2026-03-27 10:00:00']);

        $archive = array_map(
            static fn (array $months): array => array_map(
                static fn (array $posts): array => array_map(static fn (Post $post): int => $post->id, $posts),
                $months,
            ),
            $this->postService->getArchive(),
        );

        self::assertSame(
            [
                2026 => ['März' => [$lateMarch->id, $edited->id, $march->id]],
                2025 => ['Januar' => [$newYear->id]],
                2024 => ['Dezember' => [$december->id]],
            ],
            $archive,
        );
    }

    public function testGetArchiveIsEmptyWithoutPosts(): void
    {
        self::assertSame([], $this->postService->getArchive());
    }

    public function testGetFeaturedPostsIsEmptyWithoutTheFeaturedHomeSection(): void
    {
        config(['b4cms.home_featured_posts' => false]);
        Post::factory()->featured()->create();

        self::assertSame([], $this->postService->getFeaturedPosts()->modelKeys());
    }

    public function testGetFeaturedPostsReturnsTheListedFeaturedPostsNewestFirst(): void
    {
        $older = Post::factory()->featured()->create(['published_at' => now()->subDays(2)]);
        $newer = Post::factory()->featured()->create(['published_at' => now()->subDay()]);
        Post::factory()->featured()->draft()->create();
        Post::factory()->create();

        self::assertSame([$newer->id, $older->id], $this->postService->getFeaturedPosts()->modelKeys());
    }

    public function testGetFeedItemsMapsEveryListedPost(): void
    {
        $tags = Tag::factory()->count(2)->create();
        $modified = Post::factory()->hasAttached($tags)->create([
            'published_at' => now()->subYear(),
            'modified_at' => now()->subHour(),
        ]);
        $recent = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $items = $this->postService->getFeedItems();
        $urls = [route('b4cms.contents.show', $modified->slug), route('b4cms.contents.show', $recent->slug)];

        self::assertContainsOnlyInstancesOf(FeedItem::class, $items);
        self::assertSame($urls, $items->pluck('id')->all());
        self::assertSame($urls, $items->pluck('link')->all());
        self::assertSame([$modified->title, $recent->title], $items->pluck('title')->all());
        self::assertSame([$modified->description, $recent->description], $items->pluck('summary')->all());
        self::assertSame([$modified->author, $recent->author], $items->pluck('authorName')->all());
        self::assertEquals(
            [$modified->getDisplayedAt(), $recent->getDisplayedAt()],
            $items->pluck('updated')->all(),
        );
        self::assertEqualsCanonicalizing($tags->pluck('name')->all(), $items->pluck('category')->first());
        self::assertSame([], $items->pluck('category')->last());
    }

    public function testGetLastPagesOfTagsCountsOnlyTheListedPosts(): void
    {
        config(['b4cms.posts_per_page' => 2]);
        [$big, $small] = Tag::factory()->count(2)->sequence(['slug' => 'big'], ['slug' => 'small'])->create()->all();
        Post::factory()->count(3)->hasAttached($big)->create();
        Post::factory()->hasAttached($small)->create();
        Post::factory()->scheduled()->count(2)->hasAttached($small)->create();

        self::assertSame(
            ['big' => 2, 'small' => 1],
            $this->postService->getLastPagesOfTags(app(TagService::class)->getUsedTags()),
        );
    }

    public function testGetLastPostsPageRoundsUpAndIsOneWithoutPosts(): void
    {
        config(['b4cms.posts_per_page' => 3]);

        $lastPages = [$this->postService->getLastPostsPage()];

        Post::factory()->count(3)->create();
        Post::factory()->draft()->create();
        $lastPages[] = $this->postService->getLastPostsPage();

        // 4 / 3 rounds to 1, so only rounding up reaches the second page.
        Post::factory()->create();
        $lastPages[] = $this->postService->getLastPostsPage();

        self::assertSame([1, 1, 2], $lastPages);
    }

    public function testGetNeighboursOfAnUnlistedPostAreEmpty(): void
    {
        Post::factory()->count(2)->create();
        $draft = Post::factory()->draft()->create();

        self::assertSame(['newer' => null, 'older' => null], $this->postService->getNeighbours($draft));
    }

    public function testGetNeighboursReturnsTheNewerAndTheOlderPost(): void
    {
        [$oldPost, $middlePost, $newPost] = Post::factory()->count(3)->sequence(
            ['published_at' => now()->subDays(3)],
            ['published_at' => now()->subDays(2)],
            ['published_at' => now()->subDay()],
        )->create()->all();

        $middle = $this->postService->getNeighbours($middlePost);
        $newest = $this->postService->getNeighbours($newPost);
        $oldest = $this->postService->getNeighbours($oldPost);

        self::assertTrue($newPost->is($middle['newer']));
        self::assertTrue($oldPost->is($middle['older']));
        self::assertNull($newest['newer']);
        self::assertTrue($middlePost->is($newest['older']));
        self::assertTrue($middlePost->is($oldest['newer']));
        self::assertNull($oldest['older']);
    }

    public function testGetPostPageDataHoldsThePostItsOpenGraphImageRelatedPostsAndNeighbours(): void
    {
        $tag = Tag::factory()->create();
        $older = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(2)]);
        $post = Post::factory()->hasAttached($tag)->create([
            'published_at' => now()->subDay(),
            'title' => 'Hello World',
            'og_image' => null,
        ]);

        $data = $this->postService->getPostPageData($post);

        self::assertSame(['post', 'ogImage', 'relatedPosts', 'newer', 'older'], array_keys($data));
        self::assertSame($post, $data['post']);
        self::assertSame(url('/hello-world.png'), $data['ogImage']);
        self::assertSame([$older->id], $data['relatedPosts']->modelKeys());
        self::assertNull($data['newer']);
        self::assertTrue($older->is($data['older']));
    }

    public function testGetPostsPageAllowsAnEmptyFirstPage(): void
    {
        self::assertSame(0, $this->postService->getPostsPage(1)->total());
    }

    public function testGetPostsPageForTagRejectsAPageBeyondTheLast(): void
    {
        $tag = Tag::factory()->create();

        $this->expectException(PageOutOfRangeException::class);

        $this->postService->getPostsPageForTag($tag, 2);
    }

    public function testGetPostsPageForTagReturnsOnlyThePostsOfTheTag(): void
    {
        $tag = Tag::factory()->create();
        $tagged = Post::factory()->hasAttached($tag)->create();
        Post::factory()->create();

        self::assertSame(
            [$tagged->id],
            array_map(
                static fn (Post $post): int => $post->id,
                $this->postService->getPostsPageForTag($tag, 1)->items(),
            ),
        );
    }

    public function testGetPostsPagePaginatesByThePostsPerPage(): void
    {
        config(['b4cms.posts_per_page' => 2]);
        Post::factory()->count(3)->create();

        $page = $this->postService->getPostsPage(2);

        self::assertSame(2, $page->currentPage());
        self::assertSame(2, $page->lastPage());
        self::assertCount(1, $page->items());
    }

    public function testGetPostsPageRejectsAPageBeyondTheLast(): void
    {
        config(['b4cms.posts_per_page' => 2]);
        Post::factory()->count(2)->create();

        $this->expectExceptionObject(PageOutOfRangeException::forPage(2, 1));

        $this->postService->getPostsPage(2);
    }

    public function testGetPublishedPostByTitleSlugFindsTheListedPostByItsKebabCasedTitle(): void
    {
        Post::factory()->create(['title' => 'Something else']);
        $post = Post::factory()->create(['title' => 'Was mir die Marvel-Methode über agile Umsetzung beigebracht hat']);

        self::assertTrue($post->is($this->postService->getPublishedPostByTitleSlug(
            'was-mir-die-marvel-methode-uber-agile-umsetzung-beigebracht-hat',
        )));
    }

    public function testGetPublishedPostByTitleSlugRejectsADraft(): void
    {
        Post::factory()->draft()->create(['title' => 'Hidden Draft']);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('No query results for model [' . Post::class . '] hidden-draft');

        $this->postService->getPublishedPostByTitleSlug('hidden-draft');
    }

    public function testGetPublishedPostRejectsADraft(): void
    {
        $draft = Post::factory()->draft()->create();

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('No query results for model [' . Post::class . '] ' . $draft->slug);

        $this->postService->getPublishedPost($draft->slug);
    }

    public function testGetPublishedPostReturnsTheListedPostWithItsTags(): void
    {
        $post = Post::factory()->hasTags(2)->create();

        $found = $this->postService->getPublishedPost($post->slug);

        self::assertTrue($found->is($post));
        self::assertTrue($found->relationLoaded('tags'));
    }

    public function testGetPublishedPostsReturnsEveryListedPost(): void
    {
        $posts = Post::factory()->count(2)->create();
        Post::factory()->scheduled()->create();

        self::assertEqualsCanonicalizing($posts->modelKeys(), $this->postService->getPublishedPosts()->modelKeys());
    }

    public function testGetRecentPostsIncludeTheFeaturedPostsWithoutTheFeaturedHomeSection(): void
    {
        config(['b4cms.home_featured_posts' => false, 'b4cms.posts_per_index' => 2]);
        [, $featured, $newest] = Post::factory()->count(3)->sequence(
            ['published_at' => now()->subDays(3)],
            ['published_at' => now()->subDays(2), 'featured' => true],
            ['published_at' => now()->subDay()],
        )->create()->all();

        self::assertSame([$newest->id, $featured->id], $this->postService->getRecentPosts()->modelKeys());
    }

    public function testGetRecentPostsReturnsTheNewestNotFeaturedPostsUpToThePostsPerIndex(): void
    {
        config(['b4cms.posts_per_index' => 2]);
        [, $middlePost, $newPost] = Post::factory()->count(3)->sequence(
            ['published_at' => now()->subDays(3)],
            ['published_at' => now()->subDays(2)],
            ['published_at' => now()->subDay()],
        )->create()->all();
        Post::factory()->featured()->create();

        self::assertSame([$newPost->id, $middlePost->id], $this->postService->getRecentPosts()->modelKeys());
    }

    public function testGetRelatedPostsUsesTheLimit(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();
        Post::factory()->count(PostService::RELATED_POSTS_LIMIT + 2)->hasAttached($tag)->create();

        self::assertCount(PostService::RELATED_POSTS_LIMIT, $this->postService->getRelatedPosts($post));
        self::assertSame(3, PostService::RELATED_POSTS_LIMIT);
    }

    public function testSearchLimitValue(): void
    {
        self::assertSame(50, PostService::SEARCH_LIMIT);
    }

    public function testSearchPostsFindsTheTrimmedTerm(): void
    {
        $match = Post::factory()->create(['title' => 'All about Laravel']);
        Post::factory()->create(['title' => 'Something else', 'description' => 'Other', 'body' => 'Other']);

        self::assertSame([$match->id], $this->postService->searchPosts('  laravel ')->modelKeys());
    }

    public function testSearchPostsIsLimited(): void
    {
        Post::factory()->count(PostService::SEARCH_LIMIT + 1)->create(['description' => 'needle']);

        self::assertCount(PostService::SEARCH_LIMIT, $this->postService->searchPosts('needle'));
    }

    public function testSearchPostsWithAnEmptyTermFindsNothing(): void
    {
        Post::factory()->create();

        self::assertCount(0, $this->postService->searchPosts('   '));
    }
}
