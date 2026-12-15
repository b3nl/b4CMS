<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Models;

use b4CMS\Enums\ContentType;
use b4CMS\Models\Concerns\IsContent;
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PostTest extends TestCase
{
    use RefreshDatabase;

    public function testCreatingSetsThePostType(): void
    {
        self::assertSame(ContentType::POST, Post::factory()->create()->type);
        self::assertSame(ContentType::POST, Post::factory()->create()->refresh()->type);
    }

    public function testItIsContentOfTheTypePost(): void
    {
        self::assertContains(IsContent::class, class_uses_recursive(Post::class));
        self::assertSame(ContentType::POST, Post::CONTENT_TYPE);
        self::assertSame('b4cms_contents', app(Post::class)->getTable());
    }

    public function testQueriesOnlyPosts(): void
    {
        $post = Post::factory()->create();
        Page::factory()->create();

        self::assertSame([$post->slug], Post::query()->pluck('slug')->all());
    }

    public function testTagsAreOrderedBySlug(): void
    {
        $post = Post::factory()
            ->hasAttached(Tag::factory()->count(2)->sequence(['slug' => 'zebra'], ['slug' => 'alpha']))
            ->create();

        self::assertSame(['alpha', 'zebra'], $post->tags->pluck('slug')->all());
    }
}
