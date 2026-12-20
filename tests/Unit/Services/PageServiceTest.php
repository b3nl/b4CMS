<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Data\EmbeddedPageQuery;
use b4CMS\Models\Page;
use b4CMS\Services\PageService;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PageServiceTest extends TestCase
{
    use RefreshDatabase;

    private PageService $pageService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pageService = app(PageService::class);
    }

    public function testGetEmbeddedPagesReturnsThePublishedEmbeddedPagesOfTheFolder(): void
    {
        $second = Page::factory()->embedded()->create(['source_file' => 'start/02-b.md']);
        $first = Page::factory()->embedded()->create(['source_file' => 'start/01-a.md']);
        Page::factory()->embedded()->create(['source_file' => 'other/01-a.md']);

        self::assertSame(
            [$first->id, $second->id],
            $this->pageService->getEmbeddedPages(app(EmbeddedPageQuery::class, ['folder' => 'start']))->modelKeys(),
        );
    }

    public function testGetPublishedPageRejectsAPageThatIsNotListed(): void
    {
        $draft = Page::factory()->draft()->create();

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('No query results for model [' . Page::class . '] ' . $draft->slug);

        $this->pageService->getPublishedPage($draft->slug);
    }

    public function testGetPublishedPageReturnsTheListedPage(): void
    {
        $page = Page::factory()->create();

        self::assertTrue($this->pageService->getPublishedPage($page->slug)->is($page));
    }

    public function testGetPublishedPagesReturnsEveryListedPage(): void
    {
        $pages = Page::factory()->count(2)->create();
        Page::factory()->scheduled()->create();
        Page::factory()->draft()->create();

        self::assertEqualsCanonicalizing($pages->modelKeys(), $this->pageService->getPublishedPages()->modelKeys());
    }
}
