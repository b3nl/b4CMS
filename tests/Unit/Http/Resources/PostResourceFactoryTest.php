<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Http\Resources\{PostResource, PostResourceFactory, TagResourceFactory};
use b4CMS\Models\{Post, Tag};
use b4CMS\Services\{ContentUrlService, FrontMatterService};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

final class PostResourceFactoryTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    public function testCollectionResolvesEveryPostInItsOrder(): void
    {
        $this->registerFixedRoutes();
        $posts = [Post::factory()->create(['slug' => 'zebra']), Post::factory()->create(['slug' => 'alpha'])];

        $resolved = app(PostResourceFactory::class)->collection($posts)->resolve();

        self::assertSame(['zebra', 'alpha'], array_column($resolved, 'slug'));
        self::assertSame([url('/zebra'), url('/alpha')], array_column($resolved, 'url'));
    }

    public function testMakeHandsTheFactorysServicesToTheResource(): void
    {
        $post = Post::factory()->hasAttached(Tag::factory()->state(['name' => 'PHP', 'slug' => 'php']))->create();
        $urls = Mockery::mock(ContentUrlService::class);
        $urls->allows('getPostUrl')->with($post)->andReturn('https://example.com/from-the-factory');
        $urls->allows('getPostOgImageUrl')->with($post)->andReturn(null);
        $frontMatter = Mockery::mock(FrontMatterService::class);
        $frontMatter->allows('getFrontMatter')->with($post)->andReturn(['from' => 'the factory']);
        $tagUrls = Mockery::mock(ContentUrlService::class);
        $tagUrls->allows('getTagUrl')->andReturn('https://example.com/tag-from-the-factory');
        $tags = app(TagResourceFactory::class, ['contentUrlService' => $tagUrls]);

        $resolved = app(PostResourceFactory::class, [
            'contentUrlService' => $urls,
            'frontMatterService' => $frontMatter,
            'tagResourceFactory' => $tags,
        ])->make($post)->resolve();

        self::assertSame('https://example.com/from-the-factory', $resolved['url']);
        self::assertSame(['from' => 'the factory'], $resolved['front_matter']);
        self::assertSame(
            [['name' => 'PHP', 'slug' => 'php', 'url' => 'https://example.com/tag-from-the-factory']],
            $resolved['tags'],
        );
    }

    public function testMakeWrapsThePost(): void
    {
        $post = Post::factory()->create();

        $resource = app(PostResourceFactory::class)->make($post);

        self::assertInstanceOf(PostResource::class, $resource);
        self::assertSame($post, $resource->resource);
    }
}
