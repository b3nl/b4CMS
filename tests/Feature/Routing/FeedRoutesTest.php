<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Routing;

use b4CMS\Models\Post;
use b4CMS\Routing\ContentRoutes;
use b4CMS\Services\PostService;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\{Route, Router};
use Override;
use Spatie\Feed\FeedServiceProvider;
use Spatie\Feed\Http\FeedController;
use Spatie\ResponseCache\Middlewares\CacheResponse;

final class FeedRoutesTest extends TestCase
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

    public function test_feeds_serve_the_feeds_of_the_hosts_config(): void
    {
        config(['feed.feeds' => ['main' => [
            'items' => [PostService::class, 'getFeedItems'],
            'url' => '/feed.xml',
            'title' => 'Blog',
            'description' => 'The posts',
            'language' => 'en',
            'image' => '',
            'format' => 'rss',
            'view' => 'feed::rss',
            'type' => '',
            'contentType' => '',
        ]]]);
        $router = app(Router::class);
        $contentRoutes = app(ContentRoutes::class);
        $contentRoutes->contents();
        $contentRoutes->feeds();
        $router->getRoutes()->refreshNameLookups();
        $post = Post::factory()->create(['title' => 'Feed me']);

        $route = $router->getRoutes()->getByName('feeds.main');
        self::assertInstanceOf(Route::class, $route);
        self::assertSame('\\' . FeedController::class, $route->getActionName());
        self::assertContains(CacheResponse::class, $route->middleware());
        $this->get('/feed.xml')
            ->assertOk()
            ->assertSee('<title><![CDATA[Feed me]]></title>', false)
            ->assertSee(url("/{$post->slug}"));
    }
}
