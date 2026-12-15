<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Post, Tag};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class TagControllerTest extends ControllerTestCase
{
    private function getRenderedPosts(): LengthAwarePaginator
    {
        $posts = $this->renderer->getData()['posts'];
        self::assertInstanceOf(LengthAwarePaginator::class, $posts);

        return $posts;
    }

    public function test_a_page_query_parameter_does_not_page_the_posts_of_a_tag(): void
    {
        config(['b4cms.posts_per_page' => 1]);
        $tag = Tag::factory()->create(['slug' => 'php']);
        Post::factory()->hasAttached($tag)->count(2)->create();

        $this->get('/tags/php?page=2')->assertOk();

        self::assertSame(1, $this->getRenderedPosts()->currentPage());
    }

    public function test_a_tag_page_renders_a_page_of_the_posts_filed_under_it(): void
    {
        config(['b4cms.posts_per_page' => 1]);
        $tag = Tag::factory()->create(['slug' => 'php']);
        $older = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(2)]);
        $newer = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDay()]);
        Post::factory()->create();

        $this->get('/tags/php')->assertOk()->assertContent('tags.show');

        $this->assertRendered('tags.show', ['tag', 'posts']);
        $renderedTag = $this->renderer->getData()['tag'];
        self::assertInstanceOf(Tag::class, $renderedTag);
        self::assertTrue($renderedTag->is($tag));
        self::assertSame(2, $this->getRenderedPosts()->total());
        self::assertSame($newer->id, data_get($this->getRenderedPosts()->items(), '0.id'));

        $this->get('/tags/php/2')->assertOk();

        self::assertSame(2, $this->getRenderedPosts()->currentPage());
        self::assertSame($older->id, data_get($this->getRenderedPosts()->items(), '0.id'));
    }

    public function test_an_unknown_or_unused_tag_and_a_page_beyond_the_last_are_not_found(): void
    {
        $unused = Tag::factory()->create();
        $tag = Tag::factory()->create();
        Post::factory()->hasAttached($tag)->create();

        $this->get('/tags/unknown')->assertNotFound();
        $this->get("/tags/{$unused->slug}")->assertNotFound();
        $this->get("/tags/{$tag->slug}/2")->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_page_zero_and_a_tag_with_other_characters_are_not_routed(): void
    {
        $tag = Tag::factory()->create(['slug' => 'php']);
        Post::factory()->hasAttached($tag)->create();

        $this->get('/tags/php/0')->assertNotFound();
        $this->get('/tags/php/two')->assertNotFound();
        $this->get('/tags/p.hp')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_the_tag_list_renders_the_tags_of_the_listed_posts(): void
    {
        $used = Tag::factory()->create();
        $draftOnly = Tag::factory()->create();
        Post::factory()->hasAttached($used)->create();
        Post::factory()->draft()->hasAttached($draftOnly)->create();

        $this->get('/tags')->assertOk()->assertContent('tags.index');

        $this->assertRendered('tags.index', ['tags']);
        $tags = $this->renderer->getData()['tags'];
        self::assertInstanceOf(Collection::class, $tags);
        self::assertSame([$used->id], $tags->modelKeys());
    }
}
