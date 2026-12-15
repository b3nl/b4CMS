<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Models;

use b4CMS\Models\{Post, Tag};
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class TagTest extends TestCase
{
    use RefreshDatabase;

    public function testPostsAreTheFiledPosts(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create();
        Post::factory()->create();

        self::assertSame([$post->id], $tag->posts->modelKeys());
        self::assertSame(1, $tag->posts()->count());
    }
}
