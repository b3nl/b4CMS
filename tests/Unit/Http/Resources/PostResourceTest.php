<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Http\Resources\PostResourceFactory;
use b4CMS\Models\{Post, Tag};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\Fakes\UppercasingFrontMatterTransformer;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PostResourceTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    public function testAPostResolvesToExactlyItsPublicKeys(): void
    {
        $this->registerFixedRoutes();
        $tag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        $post = Post::factory()->hasAttached($tag)->create([
            'html' => '<p>Hi</p>',
            'og_image' => 'https://example.com/i.png',
            'published_at' => '2026-01-02 03:04:05',
            'modified_at' => '2026-02-03 04:05:06',
            'front_matter' => ['series' => 'Launch'],
        ]);

        $resolved = app(PostResourceFactory::class)->make($post)->resolve();

        self::assertSame(
            [
                'id', 'slug', 'url', 'title', 'description', 'html', 'author', 'published_at', 'modified_at',
                'reading_minutes', 'featured', 'og_image', 'tags', 'front_matter',
            ],
            array_keys($resolved),
        );
        self::assertSame(url("/{$post->slug}"), $resolved['url']);
        self::assertSame('<p>Hi</p>', $resolved['html']);
        self::assertSame($post->published_at->toIso8601String(), $resolved['published_at']);
        self::assertSame($post->modified_at?->toIso8601String(), $resolved['modified_at']);
        self::assertSame('https://example.com/i.png', $resolved['og_image']);
        self::assertSame([['name' => 'PHP', 'slug' => 'php', 'url' => url('/tags/php')]], $resolved['tags']);
        self::assertSame(['series' => 'Launch'], $resolved['front_matter']);
    }

    public function testThePostWithoutAnImageNamesTheGeneratedOne(): void
    {
        $this->registerFixedRoutes();
        $post = Post::factory()->create(['og_image' => null, 'modified_at' => null]);

        $resolved = app(PostResourceFactory::class)->make($post)->resolve();

        self::assertIsString($resolved['og_image']);
        self::assertStringEndsWith('.png', $resolved['og_image']);
        self::assertNull($resolved['modified_at']);
        self::assertSame([], $resolved['tags']);
    }

    public function testThePostsFrontMatterIsServedAsTheHostsTransformersShapeIt(): void
    {
        $this->registerFixedRoutes();
        app()->tag([UppercasingFrontMatterTransformer::class], FrontMatterTransformer::TAG);
        $post = Post::factory()->create(['front_matter' => ['series' => 'launch']]);

        self::assertSame(
            ['series' => 'LAUNCH', 'uppercased' => true],
            app(PostResourceFactory::class)->make($post)->resolve()['front_matter'],
        );
    }
}
