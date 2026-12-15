<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Models\Post;
use b4CMS\Routing\ContentRoutes;
use b4CMS\Services\PostService;
use b4CMS\Tests\Fakes\JsonPageRenderer;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Override;
use Spatie\Feed\FeedServiceProvider;
use Spatie\ResponseCache\Facades\ResponseCache;

/**
 * The routes of b4CMS sit behind the response cache; a route of the host does not.
 *
 * Registered without the `web` group, whose session the cache profile refuses, as the blog's routes are.
 */
final class ResponseCacheTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Also boots spatie/laravel-feed, whose `feeds` macro the registrar calls.
     *
     * @param Application $app
     *
     * @return string[]
     */
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), FeedServiceProvider::class];
    }

    private function hasBeenCached(string $uri): bool
    {
        return ResponseCache::hasBeenCached(Request::create(url($uri)));
    }

    private function registerRoutes(): void
    {
        $router = app(Router::class);
        $contentRoutes = app(ContentRoutes::class);
        $feed = [
            'items' => [PostService::class, 'getFeedItems'],
            'title' => 'Blog',
            'description' => 'The posts',
            'language' => 'en',
            'image' => '',
            'type' => '',
            'contentType' => '',
        ];
        config(['feed.feeds' => [
            'rss' => [...$feed, 'url' => '/rss.xml', 'format' => 'rss', 'view' => 'feed::rss'],
            'atom' => [...$feed, 'url' => '/atom.xml', 'format' => 'atom', 'view' => 'feed::atom'],
            'json' => [...$feed, 'url' => '/feed.json', 'format' => 'json', 'view' => 'feed::json'],
        ]]);

        $contentRoutes->home();
        $contentRoutes->posts();
        $contentRoutes->tags();
        $contentRoutes->archives();
        $contentRoutes->search();
        $contentRoutes->feeds();
        $contentRoutes->sitemap();
        $contentRoutes->robots();
        $contentRoutes->llms();
        $router->get('dashboard', static fn (): string => 'private')->name('dashboard');
        $contentRoutes->ogImages();
        $contentRoutes->contents();

        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }

    protected function setUp(): void
    {
        parent::setUp();

        app()->instance(PageRenderer::class, app(JsonPageRenderer::class));
        $this->registerRoutes();
    }

    public function test_a_cached_sitemap_and_robots_keep_their_content_type(): void
    {
        Post::factory()->create();

        foreach (['/sitemap-0.xml' => 'xml', '/robots.txt' => 'text/plain'] as $uri => $type) {
            $first = $this->get($uri)->assertOk();
            $second = $this->get($uri)->assertOk();

            self::assertTrue($this->hasBeenCached($uri), $uri);
            self::assertStringContainsString($type, (string) $first->headers->get('Content-Type'), $uri);
            self::assertSame($first->headers->get('Content-Type'), $second->headers->get('Content-Type'), $uri);
            self::assertSame($first->getContent(), $second->getContent(), $uri);
        }
    }

    public function test_a_host_route_without_the_middleware_is_not_cached(): void
    {
        $this->get('/dashboard')->assertOk()->assertSee('private');

        self::assertFalse($this->hasBeenCached('/dashboard'));
    }

    public function test_a_missing_page_is_cached_until_the_cache_is_cleared(): void
    {
        $this->get('/coming-soon')->assertNotFound();
        self::assertTrue($this->hasBeenCached('/coming-soon'));
        Post::factory()->create(['slug' => 'coming-soon', 'title' => 'Coming Soon']);

        $this->get('/coming-soon')->assertNotFound();
        ResponseCache::clear();
        $this->get('/coming-soon')->assertOk()->assertSee('Coming Soon');
    }

    public function test_a_page_is_served_from_the_cache_on_the_second_request(): void
    {
        $post = Post::factory()->create(['title' => 'First Title']);
        $uri = route('b4cms.contents.show', $post->slug, false);

        $this->get($uri)->assertSee('First Title');
        $post->update(['title' => 'Second Title']);

        $this->get($uri)->assertSee('First Title')->assertDontSee('Second Title');
    }

    public function test_a_tracking_link_shares_the_cache_entry_of_its_page(): void
    {
        $post = Post::factory()->create(['title' => 'First Title']);

        $this->get('/')->assertSee('First Title');
        $post->update(['title' => 'Second Title']);

        $this->get('/?utm_source=linkedin')->assertSee('First Title')->assertDontSee('Second Title');
    }

    public function test_an_og_image_is_served_byte_identical_from_the_cache(): void
    {
        Post::factory()->create(['title' => 'Cached Image']);

        $first = $this->get('/cached-image.png')->assertOk();
        self::assertTrue($this->hasBeenCached('/cached-image.png'));
        $second = $this->get('/cached-image.png')->assertOk();

        self::assertSame('image/png', $second->headers->get('Content-Type'));
        self::assertSame($first->getContent(), $second->getContent());
    }

    public function test_the_cache_is_off_without_the_switch(): void
    {
        config(['responsecache.enabled' => false]);
        $post = Post::factory()->create(['title' => 'First Title']);
        $uri = route('b4cms.contents.show', $post->slug, false);

        $this->get($uri)->assertSee('First Title');
        $post->update(['title' => 'Second Title']);

        $this->get($uri)->assertSee('Second Title');
    }

    public function test_the_feeds_sitemaps_and_meta_files_are_cached(): void
    {
        Post::factory()->create();

        $uris = ['/rss.xml', '/atom.xml', '/feed.json', '/sitemap-index.xml', '/sitemap-0.xml'];
        $uris = [...$uris, '/robots.txt', '/llms.txt'];

        foreach ($uris as $uri) {
            $this->get($uri)->assertOk();

            self::assertTrue($this->hasBeenCached($uri), $uri);
        }
    }

    public function test_the_search_is_not_cached(): void
    {
        foreach (['/search', '/search?q=x'] as $uri) {
            $this->get($uri)->assertOk();

            self::assertFalse($this->hasBeenCached($uri), $uri);
        }
    }
}
