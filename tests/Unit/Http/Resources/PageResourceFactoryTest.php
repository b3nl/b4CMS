<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Http\Resources\{PageResource, PageResourceFactory};
use b4CMS\Models\Page;
use b4CMS\Services\{ContentUrlService, FrontMatterService};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

final class PageResourceFactoryTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    public function testCollectionResolvesEveryPageInItsOrder(): void
    {
        $this->registerFixedRoutes();
        $pages = [Page::factory()->create(['slug' => 'zebra']), Page::factory()->create(['slug' => 'alpha'])];

        $resolved = app(PageResourceFactory::class)->collection($pages)->resolve();

        self::assertSame(['zebra', 'alpha'], array_column($resolved, 'slug'));
        self::assertSame([url('/zebra'), url('/alpha')], array_column($resolved, 'url'));
    }

    public function testMakeHandsTheFactorysServicesToTheResource(): void
    {
        $page = Page::factory()->create();
        $urls = Mockery::mock(ContentUrlService::class);
        $urls->allows('getPageUrl')->with($page)->andReturn('https://example.com/from-the-factory');
        $frontMatter = Mockery::mock(FrontMatterService::class);
        $frontMatter->allows('getFrontMatter')->with($page)->andReturn(['from' => 'the factory']);

        $resolved = app(PageResourceFactory::class, [
            'contentUrlService' => $urls,
            'frontMatterService' => $frontMatter,
        ])->make($page)->resolve();

        self::assertSame('https://example.com/from-the-factory', $resolved['url']);
        self::assertSame(['from' => 'the factory'], $resolved['front_matter']);
    }

    public function testMakeWrapsThePage(): void
    {
        $page = Page::factory()->create();

        $resource = app(PageResourceFactory::class)->make($page);

        self::assertInstanceOf(PageResource::class, $resource);
        self::assertSame($page, $resource->resource);
    }
}
