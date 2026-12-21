<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\Post;
use Illuminate\Database\Eloquent\Collection;

final class HomeControllerTest extends ControllerTestCase
{
    private function getRenderedPosts(string $key): Collection
    {
        $posts = $this->renderer->getData()[$key];
        self::assertInstanceOf(Collection::class, $posts);

        return $posts;
    }

    public function test_the_home_page_lists_featured_posts_with_the_recent_ones_without_the_featured_section(): void
    {
        config(['b4cms.home_featured_posts' => false, 'b4cms.posts_per_index' => 2]);
        $featured = Post::factory()->featured()->create(['published_at' => now()->subDays(2)]);
        $newest = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->create(['published_at' => now()->subDays(3)]);

        $this->get('/')->assertOk();

        $this->assertRendered('home', ['featuredPosts', 'recentPosts']);
        self::assertSame([], $this->getRenderedPosts('featuredPosts')->modelKeys());
        self::assertSame([$newest->id, $featured->id], $this->getRenderedPosts('recentPosts')->modelKeys());
    }

    public function test_the_home_page_renders_featured_and_recent_posts(): void
    {
        config(['b4cms.posts_per_index' => 1]);
        $featured = Post::factory()->featured()->create(['published_at' => now()->subDays(3)]);
        $recent = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->create(['published_at' => now()->subDays(2)]);
        Post::factory()->draft()->featured()->create();

        $this->get('/')->assertOk()->assertContent('home');

        $this->assertRendered('home', ['featuredPosts', 'recentPosts']);
        self::assertSame([$featured->id], $this->getRenderedPosts('featuredPosts')->modelKeys());
        self::assertSame([$recent->id], $this->getRenderedPosts('recentPosts')->modelKeys());
    }

    public function test_the_home_page_renders_without_posts(): void
    {
        $this->get('/')->assertOk();

        $this->assertRendered('home', ['featuredPosts', 'recentPosts']);
        self::assertSame([], $this->getRenderedPosts('featuredPosts')->modelKeys());
        self::assertSame([], $this->getRenderedPosts('recentPosts')->modelKeys());
    }
}
