<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Routing;

use b4CMS\Exceptions\UnknownRouteKeyException;
use b4CMS\Routing\ContentRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Routing\{Route, Router};
use Override;
use Spatie\Feed\FeedServiceProvider;
use Spatie\ResponseCache\Middlewares\{CacheResponse, DoNotCacheResponse};

final class AllRoutesTest extends TestCase
{
    /**
     * Also boots spatie/laravel-feed, whose `feeds` macro `all()` calls.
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

    /**
     * Returns the middleware of the named route.
     *
     * @param string $name
     *
     * @return string[]
     */
    private function getRouteMiddleware(string $name): array
    {
        $routes = app(Router::class)->getRoutes();
        $routes->refreshNameLookups();
        $route = $routes->getByName($name);
        assert($route instanceof Route);

        return $route->middleware();
    }

    /**
     * Returns the names of the registered routes in registration order.
     *
     * @return string[]
     */
    private function getRouteNames(): array
    {
        return array_map(
            static fn (Route $route): string => (string) $route->getName(),
            app(Router::class)->getRoutes()->getRoutes(),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['feed.feeds' => ['main' => [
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
    }

    public function test_all_registers_every_route_in_order_with_contents_last(): void
    {
        app(ContentRoutes::class)->all();

        self::assertSame(
            [
                'b4cms.home',
                'b4cms.posts.index',
                'b4cms.tags.index',
                'b4cms.tags.show',
                'b4cms.archives',
                'b4cms.search',
                'feeds.main',
                'b4cms.sitemap.index',
                'b4cms.sitemap.pages',
                'b4cms.robots',
                'b4cms.llms',
                'b4cms.og-image.site',
                'b4cms.og-image.post',
                'b4cms.contents.show',
            ],
            $this->getRouteNames(),
        );
    }

    public function test_an_unknown_except_key_registers_nothing(): void
    {
        try {
            app(ContentRoutes::class)->all(['feeds', 'post']);
            self::fail('The unknown key in except was accepted.');
        } catch (UnknownRouteKeyException $exception) {
            self::assertSame(
                'b4CMS has no route key "post"; the keys are: home, posts, tags, archives, search, feeds, sitemap, '
                . 'robots, llms, og-images, contents',
                $exception->getMessage(),
            );
        }

        self::assertSame([], $this->getRouteNames());
    }

    public function test_an_unknown_middleware_key_registers_nothing(): void
    {
        try {
            app(ContentRoutes::class)->all([], ['home' => ['signed'], 'tag' => ['signed']]);
            self::fail('The unknown key in middleware was accepted.');
        } catch (UnknownRouteKeyException $exception) {
            self::assertStringContainsString('b4CMS has no route key "tag"', $exception->getMessage());
        }

        self::assertSame([], $this->getRouteNames());
    }

    public function test_except_skips_every_route_of_a_key(): void
    {
        app(ContentRoutes::class)->all(['feeds', 'og-images']);

        $names = $this->getRouteNames();

        self::assertNotContains('feeds.main', $names);
        self::assertNotContains('b4cms.og-image.site', $names);
        self::assertNotContains('b4cms.og-image.post', $names);
        self::assertContains('b4cms.home', $names);
        self::assertContains('b4cms.contents.show', $names);
    }

    public function test_middleware_precedes_the_cache_middleware_on_every_key(): void
    {
        app(ContentRoutes::class)->all([], ['archives' => ['signed'], 'search' => ['throttle:6,1']]);

        self::assertSame(['signed', CacheResponse::class], $this->getRouteMiddleware('b4cms.archives'));
        self::assertSame(['throttle:6,1', DoNotCacheResponse::class], $this->getRouteMiddleware('b4cms.search'));
    }

    public function test_middleware_reaches_every_route_of_a_key(): void
    {
        app(ContentRoutes::class)->all([], ['tags' => ['signed'], 'feeds' => ['signed']]);

        self::assertSame(['signed', CacheResponse::class], $this->getRouteMiddleware('b4cms.tags.index'));
        self::assertSame(['signed', CacheResponse::class], $this->getRouteMiddleware('b4cms.tags.show'));
        self::assertSame(['signed', CacheResponse::class], $this->getRouteMiddleware('feeds.main'));
        self::assertSame([CacheResponse::class], $this->getRouteMiddleware('b4cms.posts.index'));
    }

    public function test_robots_without_a_sitemap_omit_the_sitemap_line(): void
    {
        app(ContentRoutes::class)->all(['sitemap']);
        app(Router::class)->getRoutes()->refreshNameLookups();

        $this->get('/robots.txt')->assertOk()
            ->assertSee("User-agent: *\nAllow: /", false)
            ->assertDontSee('Sitemap:');
    }
}
