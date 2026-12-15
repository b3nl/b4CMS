<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Page, Post, Tag};
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Group;

final class ContentControllerTest extends ControllerTestCase
{
    /**
     * The data of the page of a post, in the order the view receives them.
     */
    public const array POST_PAGE_KEYS = ['post', 'ogImage', 'relatedPosts', 'newer', 'older'];

    private function assertRenderedModel(string $key, ?Post $expected): void
    {
        $rendered = $this->renderer->getData()[$key];

        self::assertSame($expected?->id, $rendered instanceof Post ? $rendered->id : $rendered);
    }

    public function test_a_draft_or_scheduled_page_is_not_found(): void
    {
        $draft = Page::factory()->draft()->create();
        $scheduled = Page::factory()->scheduled()->create();

        $this->get("/{$draft->slug}")->assertNotFound();
        $this->get("/{$scheduled->slug}")->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_a_lone_post_renders_its_own_open_graph_image_and_no_neighbours(): void
    {
        $post = Post::factory()->create(['og_image' => 'https://example.com/image.png']);

        $this->get("/{$post->slug}")->assertOk();

        $this->assertRendered('posts.show', self::POST_PAGE_KEYS);
        $this->assertRenderedModel('post', $post);
        $this->assertRenderedModel('newer', null);
        $this->assertRenderedModel('older', null);
        $relatedPosts = $this->renderer->getData()['relatedPosts'];
        self::assertInstanceOf(Collection::class, $relatedPosts);
        self::assertSame([], $relatedPosts->modelKeys());
        self::assertSame('https://example.com/image.png', $this->renderer->getData()['ogImage']);
    }

    public function test_a_page_of_a_sub_folder_renders_under_its_folders(): void
    {
        $page = Page::factory()->create(['slug' => 'help/blog']);

        $this->get('/help/blog')->assertOk()->assertContent('pages.show');

        $this->assertRendered('pages.show', ['page']);
        $rendered = $this->renderer->getData()['page'];
        self::assertInstanceOf(Page::class, $rendered);
        self::assertTrue($rendered->is($page));
        $this->get('/help')->assertNotFound();
        $this->get('/help/blog/more')->assertNotFound();
    }

    public function test_a_page_renders_at_its_slug(): void
    {
        $page = Page::factory()->create(['slug' => 'impressum']);

        $this->get('/impressum')->assertOk();

        $this->assertRendered('pages.show', ['page']);
        $rendered = $this->renderer->getData()['page'];
        self::assertInstanceOf(Page::class, $rendered);
        self::assertTrue($rendered->is($page));
    }

    public function test_a_post_renders_with_its_open_graph_image_related_posts_and_neighbours(): void
    {
        $tag = Tag::factory()->create();
        $older = Post::factory()->create(['published_at' => now()->subDays(3)]);
        $post = Post::factory()->hasAttached($tag)->create([
            'published_at' => now()->subDays(2),
            'title' => 'Hello World',
            'og_image' => null,
        ]);
        $newer = Post::factory()->create(['published_at' => now()->subDay()]);
        $related = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(10)]);

        $this->get("/{$post->slug}")->assertOk()->assertContent('posts.show');

        $this->assertRendered('posts.show', self::POST_PAGE_KEYS);
        $this->assertRenderedModel('post', $post);
        $this->assertRenderedModel('newer', $newer);
        $this->assertRenderedModel('older', $older);
        self::assertSame(url('/hello-world.png'), $this->renderer->getData()['ogImage']);
        $relatedPosts = $this->renderer->getData()['relatedPosts'];
        self::assertInstanceOf(Collection::class, $relatedPosts);
        self::assertSame([$related->id], $relatedPosts->modelKeys());
    }

    #[Group('owasp-A01')]
    public function test_a_slug_with_other_characters_is_not_routed(): void
    {
        $this->get('/some.file')->assertNotFound();
        $this->get('/%2E%2E/etc')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_drafts_scheduled_and_unknown_posts_are_not_found(): void
    {
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->scheduled()->create();

        $this->get("/{$draft->slug}")->assertNotFound();
        $this->get("/{$scheduled->slug}")->assertNotFound();
        $this->get('/unknown')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }
}
