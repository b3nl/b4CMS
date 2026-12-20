<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Http\Resources\PageResourceFactory;
use b4CMS\Models\Page;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\Fakes\UppercasingFrontMatterTransformer;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PageResourceTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    /**
     * Resolves the page through the factory that builds its resource.
     *
     * @param Page $page
     *
     * @return mixed[]
     */
    private function resolve(Page $page): array
    {
        return app(PageResourceFactory::class)->make($page)->resolve();
    }

    public function testAPageNeverModifiedHasNoModificationDate(): void
    {
        $this->registerFixedRoutes();
        $page = Page::factory()->create(['modified_at' => null]);

        self::assertNull($this->resolve($page)['modified_at']);
    }

    public function testAPageResolvesToExactlyItsPublicKeys(): void
    {
        $this->registerFixedRoutes();
        $page = Page::factory()->create([
            'slug' => 'help/blog',
            'html' => '<p>Hi</p>',
            'published_at' => '2026-01-02 03:04:05',
            'modified_at' => '2026-02-03 04:05:06',
            'front_matter' => ['teaser' => 'More'],
        ]);

        $resolved = $this->resolve($page);

        self::assertSame(
            ['slug', 'url', 'title', 'description', 'html', 'published_at', 'modified_at', 'front_matter'],
            array_keys($resolved),
        );
        self::assertSame(url('/help/blog'), $resolved['url']);
        self::assertSame('<p>Hi</p>', $resolved['html']);
        self::assertSame($page->published_at->toIso8601String(), $resolved['published_at']);
        self::assertSame($page->modified_at?->toIso8601String(), $resolved['modified_at']);
        self::assertSame(['teaser' => 'More'], $resolved['front_matter']);
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/',
            $resolved['published_at'],
        );
    }

    public function testAnEmbeddedPageHasNoUrl(): void
    {
        $this->registerFixedRoutes();

        self::assertNull($this->resolve(Page::factory()->embedded()->create())['url']);
    }

    public function testThePagesFrontMatterIsServedAsTheHostsTransformersShapeIt(): void
    {
        $this->registerFixedRoutes();
        app()->tag([UppercasingFrontMatterTransformer::class], FrontMatterTransformer::TAG);
        $page = Page::factory()->create(['front_matter' => ['teaser' => 'more']]);

        self::assertSame(['teaser' => 'MORE', 'uppercased' => true], $this->resolve($page)['front_matter']);
    }
}
