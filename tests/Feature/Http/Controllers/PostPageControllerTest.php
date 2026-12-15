<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Page, Post};
use b4CMS\Services\ContentUrlService;
use b4CMS\Tests\Concerns\RegistersSeparateContentRoutes;
use Illuminate\Database\Eloquent\Collection;
use Override;
use PHPUnit\Framework\Attributes\Group;

final class PostPageControllerTest extends ControllerTestCase
{
    use RegistersSeparateContentRoutes;

    #[Override]
    protected function registerRoutes(): void
    {
        $this->registerSeparateContentRoutes();
    }

    #[Group('owasp-A01')]
    public function test_a_nested_slug_or_one_with_other_characters_is_not_routed(): void
    {
        $post = Post::factory()->create();

        $this->get("/blog/{$post->slug}/more")->assertNotFound();
        $this->get('/blog/some.file')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_a_page_is_not_served_as_a_post(): void
    {
        $page = Page::factory()->create(['slug' => 'impressum']);

        $this->get("/blog/{$page->slug}")->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_a_post_renders_under_the_posts_prefix(): void
    {
        $older = Post::factory()->create(['published_at' => now()->subDays(2)]);
        $post = Post::factory()->create(['published_at' => now()->subDay(), 'og_image' => null]);

        $this->get("/blog/{$post->slug}")->assertOk()->assertContent('posts.show');

        $this->assertRendered('posts.show', ContentControllerTest::POST_PAGE_KEYS);
        $rendered = $this->renderer->getData()['post'];
        self::assertInstanceOf(Post::class, $rendered);
        self::assertTrue($rendered->is($post));
        self::assertNull($this->renderer->getData()['newer']);
        self::assertSame($older->id, data_get($this->renderer->getData()['older'], 'id'));
        self::assertInstanceOf(Collection::class, $this->renderer->getData()['relatedPosts']);
        self::assertSame(
            url('/blog/' . app(ContentUrlService::class)->getTitleSlug($post) . '.png'),
            $this->renderer->getData()['ogImage'],
        );
    }

    public function test_drafts_scheduled_and_unknown_posts_are_not_found(): void
    {
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->scheduled()->create();

        $this->get("/blog/{$draft->slug}")->assertNotFound();
        $this->get("/blog/{$scheduled->slug}")->assertNotFound();
        $this->get('/blog/unknown')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }
}
