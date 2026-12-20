<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Http\Resources\{TagResource, TagResourceFactory};
use b4CMS\Models\Tag;
use b4CMS\Services\ContentUrlService;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Mockery;

final class TagResourceFactoryTest extends TestCase
{
    use RegistersFixedRoutes;

    public function testCollectionResolvesEveryTagInItsOrder(): void
    {
        $this->registerFixedRoutes();
        $tags = [
            app(Tag::class, ['attributes' => ['name' => 'Zebra', 'slug' => 'zebra']]),
            app(Tag::class, ['attributes' => ['name' => 'Alpha', 'slug' => 'alpha']]),
        ];

        $resolved = app(TagResourceFactory::class)->collection($tags)->resolve();

        self::assertSame(['zebra', 'alpha'], array_column($resolved, 'slug'));
        self::assertSame([url('/tags/zebra'), url('/tags/alpha')], array_column($resolved, 'url'));
    }

    public function testMakeHandsTheFactorysUrlServiceToTheResource(): void
    {
        $tag = app(Tag::class, ['attributes' => ['name' => 'PHP', 'slug' => 'php']]);
        $urls = Mockery::mock(ContentUrlService::class);
        $urls->allows('getTagUrl')->with($tag)->andReturn('https://example.com/from-the-factory');

        self::assertSame(
            'https://example.com/from-the-factory',
            app(TagResourceFactory::class, ['contentUrlService' => $urls])->make($tag)->resolve()['url'],
        );
    }

    public function testMakeWrapsTheTag(): void
    {
        $tag = app(Tag::class, ['attributes' => ['name' => 'PHP', 'slug' => 'php']]);

        $resource = app(TagResourceFactory::class)->make($tag);

        self::assertInstanceOf(TagResource::class, $resource);
        self::assertSame($tag, $resource->resource);
    }
}
