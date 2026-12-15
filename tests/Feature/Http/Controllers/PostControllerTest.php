<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PostControllerTest extends ControllerTestCase
{
    private function getRenderedPosts(): LengthAwarePaginator
    {
        $posts = $this->renderer->getData()['posts'];
        self::assertInstanceOf(LengthAwarePaginator::class, $posts);

        return $posts;
    }

    public function test_a_page_beyond_the_last_is_not_found(): void
    {
        Post::factory()->create();

        $this->get('/posts/2')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_a_page_query_parameter_does_not_page_the_list(): void
    {
        config(['b4cms.posts_per_page' => 1]);
        Post::factory()->create(['published_at' => now()->subDays(2)]);
        Post::factory()->create(['published_at' => now()->subDay()]);

        $this->get('/posts?page=2')->assertOk();

        self::assertSame(1, $this->getRenderedPosts()->currentPage());
    }

    public function test_page_zero_and_non_numeric_pages_are_not_routed(): void
    {
        $this->get('/posts/0')->assertNotFound();
        $this->get('/posts/two')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_the_post_list_renders_a_page_of_the_listed_posts(): void
    {
        config(['b4cms.posts_per_page' => 2]);
        [$oldest, $middle, $newest] = Post::factory()->count(3)->sequence(
            ['published_at' => now()->subDays(3)],
            ['published_at' => now()->subDays(2)],
            ['published_at' => now()->subDay()],
        )->create()->all();
        Post::factory()->draft()->create();

        $this->get('/posts')->assertOk()->assertContent('posts.index');

        $this->assertRendered('posts.index', ['posts']);
        self::assertSame(1, $this->getRenderedPosts()->currentPage());
        self::assertSame(3, $this->getRenderedPosts()->total());
        self::assertSame([$newest->id, $middle->id], array_column($this->getRenderedPosts()->items(), 'id'));

        $this->get('/posts/2')->assertOk();

        $this->assertRendered('posts.index', ['posts']);
        self::assertSame(2, $this->getRenderedPosts()->currentPage());
        self::assertSame([$oldest->id], array_column($this->getRenderedPosts()->items(), 'id'));
    }
}
