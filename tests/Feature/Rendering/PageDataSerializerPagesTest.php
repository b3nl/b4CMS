<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Rendering;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Http\Requests\SearchRequest;
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\Fakes\JsonPageRenderer;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class PageDataSerializerPagesTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    private const array FORBIDDEN_KEYS = ['markdown', 'body', 'type', 'source_file', 'canonical_url', 'draft'];

    // Asserts that no array in the payload, at any depth, has a forbidden key.
    private static function assertNoForbiddenKeys(mixed $payload): void
    {
        if (!is_array($payload)) {
            return;
        }

        foreach ($payload as $key => $value) {
            self::assertNotContains($key, self::FORBIDDEN_KEYS);
            self::assertNoForbiddenKeys($value);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->app?->instance(PageRenderer::class, app(JsonPageRenderer::class));
    }

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);

        parent::tearDown();
    }

    public function test_an_invalid_search_serializes_its_error_with_status_422(): void
    {
        $term = str_repeat('a', SearchRequest::MAX_TERM_LENGTH + 1);

        $response = $this->get('/search?q=' . $term)->assertUnprocessable();

        self::assertSame('search', $response->json('page'));
        self::assertSame(['error', 'posts', 'term'], array_keys((array) $response->json('data')));
        self::assertSame([], $response->json('data.posts'));
    }

    public function test_every_page_serializes_to_plain_arrays(): void
    {
        $tag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        $newer = Post::factory()->hasAttached($tag)->create([
            'title' => 'Searchable',
            'published_at' => now()->subDay(),
        ]);
        $post = Post::factory()->hasAttached($tag)->create(['featured' => true, 'published_at' => now()->subDays(2)]);
        $oldest = Post::factory()->create(['published_at' => now()->subDays(3)]);
        $page = Page::factory()->create(['slug' => 'impressum']);

        $urls = [
            'home' => '/',
            'posts.index' => '/posts',
            'tags.index' => '/tags',
            'tags.show' => '/tags/php',
            'archives' => '/archives',
            'search' => '/search?q=Searchable',
            'posts.show' => "/{$post->slug}",
            'pages.show' => "/{$page->slug}",
        ];

        foreach ($urls as $key => $url) {
            $response = $this->get($url)->assertOk();

            self::assertSame($key, $response->json('page'));
            self::assertIsArray($response->json('data'));
            self::assertNoForbiddenKeys($response->json());
        }

        $postPage = $this->get("/{$post->slug}");
        self::assertSame($newer->slug, $postPage->json('data.newer.slug'));
        self::assertSame($oldest->slug, $postPage->json('data.older.slug'));
        self::assertSame(url('/tags/php'), $this->get('/tags')->json('data.tags.0.url'));
        self::assertSame(2, $this->get('/tags/php')->json('data.posts.meta.total'));
    }

    public function test_list_pages_load_the_tags_of_their_posts_eagerly(): void
    {
        $tag = Tag::factory()->create(['slug' => 'php']);
        [, $post] = Post::factory()->count(4)->hasAttached($tag)->sequence(
            ['title' => 'Searchable one', 'featured' => true, 'published_at' => now()->subDays(1)],
            ['title' => 'Searchable two', 'featured' => true, 'published_at' => now()->subDays(2)],
            ['title' => 'Searchable three', 'featured' => false, 'published_at' => now()->subDays(3)],
            ['title' => 'Searchable four', 'featured' => false, 'published_at' => now()->subDays(4)],
        )->create()->all();
        // A lazy load of the tags of a post in a list now throws instead of querying once per post.
        Model::preventLazyLoading();

        foreach (['/', '/posts', '/tags/php', '/archives', '/search?q=Searchable', "/{$post->slug}"] as $url) {
            $this->get($url)->assertOk();
        }

        $postPage = $this->get("/{$post->slug}")->assertJsonCount(3, 'data.relatedPosts');
        self::assertSame('php', $postPage->json('data.newer.tags.0.slug'));
    }
}
