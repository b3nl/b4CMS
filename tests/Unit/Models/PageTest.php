<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Models;

use b4CMS\Enums\ContentType;
use b4CMS\Models\Concerns\IsContent;
use b4CMS\Models\{Page, Post};
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PageTest extends TestCase
{
    use RefreshDatabase;

    public function testCreatingSetsThePageType(): void
    {
        self::assertSame(ContentType::PAGE, Page::factory()->create()->type);
        self::assertSame(ContentType::PAGE, Page::factory()->create()->refresh()->type);
    }

    public function testExpandedPageIsThePageOfTheSlug(): void
    {
        $expandedPage = Page::factory()->create(['slug' => 'help/about']);
        Post::factory()->create(['slug' => 'help-about']);
        $page = Page::factory()->embedded()->expandingTo($expandedPage, 'About us')->create();

        self::assertTrue($page->expandedPage?->is($expandedPage));
        self::assertTrue($page->embedded);
        self::assertSame('About us', $page->expanded_page_label);
        self::assertNull(Page::factory()->create()->expandedPage);
    }

    public function testItIsContentOfTheTypePage(): void
    {
        self::assertContains(IsContent::class, class_uses_recursive(Page::class));
        self::assertSame(ContentType::PAGE, Page::CONTENT_TYPE);
        self::assertSame('b4cms_contents', app(Page::class)->getTable());
    }

    public function testQueriesOnlyPages(): void
    {
        $page = Page::factory()->create();
        Post::factory()->create();

        self::assertSame([$page->slug], Page::query()->pluck('slug')->all());
    }
}
