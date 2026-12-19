<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Http\Resources\PageResource;
use b4CMS\Models\Page;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PageResourceTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    public function testAPageNeverModifiedHasNoModificationDate(): void
    {
        $this->registerFixedRoutes();
        $page = Page::factory()->create(['modified_at' => null]);

        self::assertNull(PageResource::make($page)->resolve()['modified_at']);
    }

    public function testAPageResolvesToExactlyItsPublicKeys(): void
    {
        $this->registerFixedRoutes();
        $page = Page::factory()->create([
            'slug' => 'help/blog',
            'html' => '<p>Hi</p>',
            'published_at' => '2026-01-02 03:04:05',
            'modified_at' => '2026-02-03 04:05:06',
        ]);

        $resolved = PageResource::make($page)->resolve();

        self::assertSame(
            ['slug', 'url', 'title', 'description', 'html', 'published_at', 'modified_at', 'expanded_page'],
            array_keys($resolved),
        );
        self::assertSame(url('/help/blog'), $resolved['url']);
        self::assertSame('<p>Hi</p>', $resolved['html']);
        self::assertSame($page->published_at->toIso8601String(), $resolved['published_at']);
        self::assertSame($page->modified_at?->toIso8601String(), $resolved['modified_at']);
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/',
            $resolved['published_at'],
        );
    }

    public function testAPageWhoseExpandedPageIsGoneOrUnlabelledLinksNone(): void
    {
        $this->registerFixedRoutes();
        $expandedPage = Page::factory()->create();
        $gone = Page::factory()->create(['expanded_page' => 'gone', 'expanded_page_label' => 'Gone']);
        $unlabelled = Page::factory()->create(['expanded_page' => $expandedPage->slug]);

        self::assertNull(PageResource::make($gone)->resolve()['expanded_page']);
        self::assertNull(PageResource::make($unlabelled)->resolve()['expanded_page']);
    }

    public function testAPageWithoutExpandedPageLinksNone(): void
    {
        $this->registerFixedRoutes();

        self::assertNull(PageResource::make(Page::factory()->create())->resolve()['expanded_page']);
    }

    public function testAnEmbeddedPageHasNoUrlButLinksItsExpandedPage(): void
    {
        $this->registerFixedRoutes();
        $expandedPage = Page::factory()->create(['slug' => 'help/occurrences']);
        $page = Page::factory()->embedded()->expandingTo($expandedPage, 'How occurrences work')->create();

        $resolved = PageResource::make($page)->resolve();

        self::assertNull($resolved['url']);
        self::assertSame(
            ['url' => url('/help/occurrences'), 'label' => 'How occurrences work'],
            $resolved['expanded_page'],
        );
    }
}
