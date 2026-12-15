<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Routing;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Enums\ContentType;
use b4CMS\Models\{Post, Tag};
use b4CMS\Routing\ContentRoutes;
use b4CMS\Services\{ContentUrlService, PostService, ReservedSlugService, StructuredDataService};
use b4CMS\Tests\Concerns\RegistersSeparateContentRoutes;
use b4CMS\Tests\Fakes\{FakePageRenderer, JsonPageRenderer};
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use Override;
use Spatie\Feed\FeedServiceProvider;

/**
 * A host that serves its posts under `/blog` and its pages at the root, as uphptime will.
 */
final class SeparateContentRoutesTest extends TestCase
{
    use RefreshDatabase;
    use RegistersSeparateContentRoutes;

    /**
     * A feed of the host's `config/feed.php`, without its items.
     */
    private const array FEED = [
        'url' => '/feed.xml',
        'title' => 'Blog',
        'description' => 'The posts',
        'language' => 'en',
        'image' => '',
        'format' => 'rss',
        'view' => 'feed::rss',
        'type' => '',
        'contentType' => '',
    ];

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

    public function test_a_json_host_without_tag_routes_serializes_the_tags_without_url(): void
    {
        app()->instance(PageRenderer::class, app(JsonPageRenderer::class));
        $this->registerSeparateContentRoutes();
        $tag = Tag::factory()->create();
        Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(2)]);
        $post = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDay()]);

        $response = $this->get("/blog/{$post->slug}")->assertOk();

        $expectedTags = [['name' => $tag->name, 'slug' => $tag->slug, 'url' => null]];
        self::assertSame($expectedTags, $response->json('data.post.tags'));
        self::assertSame($expectedTags, $response->json('data.relatedPosts.0.tags'));
    }

    public function test_reserved_slugs_are_scoped_to_the_content_routes_prefix(): void
    {
        app(Router::class)->get('dashboard', static fn (): string => '')->name('dashboard');
        $this->registerSeparateContentRoutes();
        $reservedSlugService = app(ReservedSlugService::class);

        self::assertTrue($reservedSlugService->isReserved('dashboard', ContentType::PAGE));
        self::assertFalse($reservedSlugService->isReserved('dashboard', ContentType::POST));
        self::assertTrue($reservedSlugService->isReserved('og.png', ContentType::POST));
        self::assertFalse($reservedSlugService->isReserved('og.png', ContentType::PAGE));
        self::assertTrue($reservedSlugService->isReserved('blog/about', ContentType::PAGE));
    }

    public function test_urls_follow_the_hosts_prefix_and_route_name_prefix(): void
    {
        $renderer = new FakePageRenderer();
        app()->instance(PageRenderer::class, $renderer);
        config(['feed.feeds' => ['main' => [...self::FEED, 'items' => [PostService::class, 'getFeedItems']]]]);
        $this->registerSeparateContentRoutes();
        app(Router::class)->prefix(self::POSTS_PREFIX)->group(static fn () => app(ContentRoutes::class)->feeds());
        app(Router::class)->getRoutes()->refreshNameLookups();
        $tag = Tag::factory()->create();
        $older = Post::factory()->hasAttached($tag)->create(['published_at' => now()->subDays(2)]);
        $post = Post::factory()->hasAttached($tag)->create([
            'published_at' => now()->subDay(),
            'title' => 'Hello World',
            'og_image' => null,
        ]);
        $contentUrlService = app(ContentUrlService::class);
        $postUrl = url("/blog/{$post->slug}");
        $olderUrl = url("/blog/{$older->slug}");

        $this->get("/blog/{$post->slug}")->assertOk();

        $nextPost = $renderer->getData()['older'] ?? null;
        $relatedPosts = $renderer->getData()['relatedPosts'] ?? null;
        self::assertInstanceOf(Post::class, $nextPost);
        self::assertInstanceOf(Collection::class, $relatedPosts);
        self::assertSame($olderUrl, $contentUrlService->getPostUrl($nextPost));
        $relatedPost = $relatedPosts->sole();
        self::assertInstanceOf(Post::class, $relatedPost);
        self::assertSame($olderUrl, $contentUrlService->getPostUrl($relatedPost));
        self::assertSame(url('/blog/hello-world.png'), $renderer->getData()['ogImage'] ?? null);
        self::assertSame(url('/blog/feed.xml'), route('feeds.main'));
        $feedItems = app(PostService::class)->getFeedItems();
        self::assertSame([$postUrl, $olderUrl], $feedItems->pluck('id')->all());
        self::assertSame([$postUrl, $olderUrl], $feedItems->pluck('link')->all());
        self::assertStringContainsString(
            '"url":"' . $postUrl . '","mainEntityOfPage":"' . $postUrl . '"',
            app(StructuredDataService::class)->getPageScript($post, $postUrl),
        );
    }
}
