<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Repositories;

use b4CMS\Models\{Post, Tag};
use b4CMS\Repositories\PostRepository;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

final class PostRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PostRepository $postRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->postRepository = app(PostRepository::class);
    }

    public function testCountPublishedCountsOnlyListedPosts(): void
    {
        Post::factory()->count(2)->create();
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        self::assertSame(2, $this->postRepository->countPublished());
    }

    public function testDeleteAllExceptDeletesTheOtherPostsWithTheirTagLinks(): void
    {
        $kept = Post::factory()->hasTags(1)->create();
        Post::factory()->count(2)->hasTags(1)->create();

        self::assertSame(2, $this->postRepository->deleteAllExcept([$kept->slug]));
        self::assertSame([$kept->id], Post::query()->pluck('id')->all());
        $this->assertDatabaseCount('b4cms_post_tag', 1);
    }

    public function testFindBySlugFindsDraftsToo(): void
    {
        $draft = Post::factory()->draft()->create();

        self::assertTrue($draft->is($this->postRepository->findBySlug($draft->slug)));
        self::assertNull($this->postRepository->findBySlug('missing'));
    }

    public function testFindPublishedBySlugIgnoresUnlistedPosts(): void
    {
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->scheduled()->create();

        self::assertNull($this->postRepository->findPublishedBySlug($draft->slug));
        self::assertNull($this->postRepository->findPublishedBySlug($scheduled->slug));
    }

    public function testGetFeaturedAndGetRecentNotFeaturedSplitThePosts(): void
    {
        $featured = Post::factory()->featured()->create();
        $recent = Post::factory()->create();

        self::assertSame([$featured->id], $this->postRepository->getFeatured()->modelKeys());
        self::assertSame([$recent->id], $this->postRepository->getRecentNotFeatured(5)->modelKeys());
    }

    public function testGetPublishedForSearchReturnsTheListedPostsWithTheirBodyNewestFirst(): void
    {
        $older = Post::factory()->create(['published_at' => now()->subDays(2), 'body' => 'Older body']);
        $newer = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $posts = $this->postRepository->getPublishedForSearch();

        self::assertSame([$newer->id, $older->id], $posts->modelKeys());
        $oldest = $posts->last();
        self::assertInstanceOf(Post::class, $oldest);
        self::assertSame($older->body, $oldest->body);
        self::assertArrayNotHasKey('html', $oldest->getAttributes());
    }

    public function testGetPublishedLoadsTheTagsOfTheListedPostsNewestFirst(): void
    {
        $older = Post::factory()->hasTags(2)->create(['published_at' => now()->subDays(2)]);
        $newer = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $posts = $this->postRepository->getPublished();

        self::assertSame([$newer->id, $older->id], $posts->modelKeys());
        self::assertTrue($posts->every(fn (Post $post): bool => $post->relationLoaded('tags')));
        $oldest = $posts->last();
        self::assertInstanceOf(Post::class, $oldest);
        self::assertCount(2, $oldest->tags);
        self::assertArrayNotHasKey('body', $oldest->getAttributes());
    }

    public function testGetPublishedOrdersByTheModificationElseThePublicationDate(): void
    {
        $modified = Post::factory()->create(['published_at' => now()->subYear(), 'modified_at' => now()->subHour()]);
        $recent = Post::factory()->create(['published_at' => now()->subDay()]);
        $old = Post::factory()->create(['published_at' => now()->subMonth()]);

        self::assertSame(
            [$modified->id, $recent->id, $old->id],
            $this->postRepository->getPublished()->modelKeys(),
        );
    }

    public function testGetRecentReturnsTheNewestListedPostsFeaturedOnesIncluded(): void
    {
        Post::factory()->create(['published_at' => now()->subDays(3)]);
        $featured = Post::factory()->featured()->create(['published_at' => now()->subDays(2)]);
        $newest = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->draft()->create();

        $recent = $this->postRepository->getRecent(2);

        self::assertSame([$newest->id, $featured->id], $recent->modelKeys());
        self::assertTrue($recent->every(fn (Post $listed): bool => $listed->relationLoaded('tags')));
    }

    public function testGetRelatedBreaksTiesByListOrder(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();
        $older = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(3)]);
        $newer = Post::factory()->hasAttached($tag)->create([
            'published_at' => now()->subDays(5),
            'modified_at' => now()->subDay(),
        ]);

        $related = $this->postRepository->getRelated($post, 5);

        self::assertSame([$newer->id, $older->id], $related->modelKeys());
        self::assertTrue($related->every(fn (Post $listed): bool => $listed->relationLoaded('tags')));
    }

    public function testGetRelatedNeverReturnsThePostItself(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();

        self::assertCount(0, $this->postRepository->getRelated($post, 5));
    }

    public function testGetRelatedOfAPostWithoutTagsIsEmpty(): void
    {
        $post = Post::factory()->create();
        Post::factory()->hasTags(1)->create();

        self::assertCount(0, $this->postRepository->getRelated($post, 5));
    }

    public function testGetRelatedOrdersBySharedTags(): void
    {
        [$first, $second, $third, $other] = Tag::factory()->count(4)->create()->all();
        $post = Post::factory()->hasAttached([$first, $second, $third])->create(['published_at' => now()->subDays(9)]);
        $one = Post::factory()->hasAttached([$first, $other])->create(['published_at' => now()->subDay()]);
        $two = Post::factory()->hasAttached([$first, $second])->create(['published_at' => now()->subDays(8)]);
        Post::factory()->hasAttached($other)->create();

        self::assertSame([$two->id, $one->id], $this->postRepository->getRelated($post, 5)->modelKeys());
    }

    public function testGetRelatedRespectsTheLimit(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();
        Post::factory()->count(3)->hasAttached($tag)->create();

        self::assertCount(2, $this->postRepository->getRelated($post, 2));
    }

    public function testGetRelatedSkipsUnlistedPosts(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();
        Post::factory()->draft()->hasAttached($tag)->create();
        Post::factory()->scheduled()->hasAttached($tag)->create();
        $listed = Post::factory()->hasAttached($tag)->create();

        self::assertSame([$listed->id], $this->postRepository->getRelated($post, 5)->modelKeys());
    }

    public function testHasBecomeVisibleBetweenFindsContentCrossingItsTime(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Post::factory()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertTrue($this->postRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresContentStillScheduled(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Post::factory()->create(['published_at' => '2026-12-04 12:21:00']);

        self::assertFalse($this->postRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresContentVisibleBefore(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Post::factory()->create(['published_at' => '2026-12-04 12:19:00']);

        self::assertFalse($this->postRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresDrafts(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Post::factory()->draft()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertFalse($this->postRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testListsLeaveOutTheBodies(): void
    {
        Post::factory()->create();

        $post = $this->postRepository->getPublished()->sole();

        self::assertSame(
            ['id', 'slug', 'title', 'description', 'author', 'featured', 'published_at', 'modified_at'],
            array_keys($post->getAttributes()),
        );
    }

    public function testPaginatePublishedForTagIgnoresPostsOfOtherTags(): void
    {
        [$tag, $other] = Tag::factory()->count(2)->create()->all();
        $tagged = Post::factory()->hasAttached($tag)->create();
        Post::factory()->hasAttached($other)->create();

        $page = $this->postRepository->paginatePublishedForTag($tag, 10, 1);

        self::assertSame([$tagged->id], array_map(static fn (Post $post): int => $post->id, $page->items()));
    }

    public function testPostsOfTheSameDateAreOrderedNewestIdFirst(): void
    {
        [$first, $second] = Post::factory()->count(2)->create(['published_at' => now()->subDay()])->all();

        self::assertSame(
            [$second->id, $first->id],
            $this->postRepository->getPublished()->modelKeys(),
        );
    }
}
