<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Repositories;

use b4CMS\Models\{Page, Post};
use b4CMS\Repositories\PageRepository;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

final class PageRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PageRepository $pageRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pageRepository = app(PageRepository::class);
    }

    public function testDeleteAllExceptDeletesTheOtherPagesButNeverPosts(): void
    {
        $kept = Page::factory()->create();
        Page::factory()->count(2)->create();
        $post = Post::factory()->create();

        self::assertSame(2, $this->pageRepository->deleteAllExcept([$kept->slug]));
        self::assertSame([$kept->id], Page::query()->pluck('id')->all());
        self::assertSame([$post->id], Post::query()->pluck('id')->all());
    }

    public function testFindBySlugFindsDraftsButNoPosts(): void
    {
        $draft = Page::factory()->draft()->create();
        $post = Post::factory()->create();

        self::assertTrue($draft->is($this->pageRepository->findBySlug($draft->slug)));
        self::assertNull($this->pageRepository->findBySlug($post->slug));
        self::assertNull($this->pageRepository->findBySlug('missing'));
    }

    public function testFindPublishedBySlugIgnoresEmbeddedPagesAndLoadsTheExpandedPage(): void
    {
        $expandedPage = Page::factory()->create();
        $page = Page::factory()->expandingTo($expandedPage)->create();
        $embedded = Page::factory()->embedded()->create();

        $found = $this->pageRepository->findPublishedBySlug($page->slug);

        self::assertTrue($found?->relationLoaded('expandedPage'));
        self::assertTrue($found->expandedPage?->is($expandedPage));
        self::assertNull($this->pageRepository->findPublishedBySlug($embedded->slug));
    }

    public function testFindPublishedBySlugIgnoresUnlistedPagesAndPosts(): void
    {
        $page = Page::factory()->create();
        $draft = Page::factory()->draft()->create();
        $scheduled = Page::factory()->scheduled()->create();
        $post = Post::factory()->create();

        self::assertTrue($page->is($this->pageRepository->findPublishedBySlug($page->slug)));
        self::assertNull($this->pageRepository->findPublishedBySlug($draft->slug));
        self::assertNull($this->pageRepository->findPublishedBySlug($scheduled->slug));
        self::assertNull($this->pageRepository->findPublishedBySlug($post->slug));
    }

    public function testGetPublishedEmbeddedMatchesAFolderWithLettersBeyondAscii(): void
    {
        $page = Page::factory()->embedded('über')->create();

        self::assertSame([$page->id], $this->pageRepository->getPublishedEmbedded('über')->modelKeys());
    }

    public function testGetPublishedEmbeddedReturnsThePublishedEmbeddedPagesInAndBelowTheFolderByFileName(): void
    {
        $expandedPage = Page::factory()->create(['slug' => 'help/about']);
        Page::factory()->embedded()->create(['slug' => 'c', 'source_file' => 'start/sub/01-c.md']);
        Page::factory()
            ->embedded()
            ->expandingTo($expandedPage)
            ->create(['slug' => 'a', 'source_file' => 'start/02-a.md']);
        Page::factory()->embedded()->create(['slug' => 'b', 'source_file' => 'start/01-b.md']);
        Page::factory()->embedded()->draft()->create(['source_file' => 'start/03-draft.md']);
        Page::factory()->embedded()->scheduled()->create(['source_file' => 'start/04-scheduled.md']);
        Page::factory()->create(['slug' => 'start/listed', 'source_file' => 'start/05-listed.md']);
        Page::factory()->embedded()->create(['source_file' => 'start-page/01-other.md']);
        Page::factory()->embedded()->create(['source_file' => 'other/start/01-other.md']);

        $pages = $this->pageRepository->getPublishedEmbedded('start');

        self::assertSame(['b', 'a', 'c'], $pages->pluck('slug')->all());
        self::assertTrue($pages->every(static fn (Page $page): bool => $page->relationLoaded('expandedPage')));
        self::assertTrue($pages[1]->expandedPage?->is($expandedPage));
    }

    public function testGetPublishedReturnsListedPagesOrderedBySlug(): void
    {
        Page::factory()->create(['slug' => 'zebra']);
        Page::factory()->create(['slug' => 'alpha']);
        Page::factory()->draft()->create(['slug' => 'draft']);
        Page::factory()->scheduled()->create(['slug' => 'scheduled']);
        Page::factory()->embedded()->create(['slug' => 'embedded']);
        Post::factory()->create(['slug' => 'a-post']);

        $pages = $this->pageRepository->getPublished();

        self::assertSame(['alpha', 'zebra'], $pages->pluck('slug')->all());
        self::assertTrue($pages->every(static fn (Page $page): bool => $page->relationLoaded('expandedPage')));
    }

    public function testHasBecomeVisibleBetweenFindsContentCrossingItsTime(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Page::factory()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertTrue($this->pageRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresContentStillScheduled(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Page::factory()->create(['published_at' => '2026-12-04 12:21:00']);

        self::assertFalse($this->pageRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresContentVisibleBefore(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Page::factory()->create(['published_at' => '2026-12-04 12:19:00']);

        self::assertFalse($this->pageRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }

    public function testHasBecomeVisibleBetweenIgnoresDrafts(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        Page::factory()->draft()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertFalse($this->pageRepository->hasBecomeVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        ));
    }
}
