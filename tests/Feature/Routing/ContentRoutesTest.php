<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Routing;

use b4CMS\Http\Controllers\{
    ArchiveController,
    ContentController,
    HomeController,
    MetaController,
    OgImageController,
    PageController,
    PostController,
    PostPageController,
    SearchController,
    SitemapController,
    TagController,
};
use b4CMS\Routing\ContentRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Routing\{Route, Router};
use Spatie\ResponseCache\Middlewares\{CacheResponse, DoNotCacheResponse};

final class ContentRoutesTest extends TestCase
{
    private const string NESTED_SLUG_PATTERN = self::SLUG_PATTERN . '(?:/' . self::SLUG_PATTERN . ')*';

    private const string PAGE_PATTERN = '[1-9][0-9]*';

    private const string SLUG_PATTERN = '[A-Za-z0-9_-]+';

    private ContentRoutes $contentRoutes;

    private Router $router;

    /**
     * Describes the registered route of a name: its verbs, path, constraints, middleware and action.
     *
     * @param string $name
     *
     * @return array{string[], string, array, string[], string}
     */
    private function describeRoute(string $name): array
    {
        $route = $this->router->getRoutes()->getByName($name);
        self::assertInstanceOf(Route::class, $route);

        return [$route->methods(), $route->uri(), $route->wheres, $route->middleware(), $route->getActionName()];
    }

    private function refreshRoutes(): void
    {
        $this->router->getRoutes()->refreshNameLookups();
        $this->router->getRoutes()->refreshActionLookups();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = app(Router::class);
        $this->contentRoutes = app(ContentRoutes::class);
    }

    public function test_archives_run_the_middleware_the_host_gives_them(): void
    {
        $this->contentRoutes->archives(['signed']);
        $this->refreshRoutes();

        $this->get('/archives')->assertForbidden();
    }

    public function test_every_route_is_registered_with_its_name_path_constraints_and_middleware(): void
    {
        $get = ['GET', 'HEAD'];
        $cached = ['web', CacheResponse::class];
        $this->router->middleware('web')->group(function (): void {
            $this->contentRoutes->home();
            $this->contentRoutes->posts();
            $this->contentRoutes->tags();
            $this->contentRoutes->archives(['signed']);
            $this->contentRoutes->search(['throttle:60,1']);
            $this->contentRoutes->sitemap();
            $this->contentRoutes->robots();
            $this->contentRoutes->llms();
            $this->contentRoutes->ogImages();
            $this->contentRoutes->contents();
        });
        $this->router->prefix('blog')->group(fn () => $this->contentRoutes->postPages());
        $this->router->prefix('docs')->group(fn () => $this->contentRoutes->pages());
        $this->refreshRoutes();

        $expected = [
            'b4cms.home' => [$get, '/', [], $cached, HomeController::class],
            'b4cms.posts.index' => [
                $get,
                'posts/{page?}',
                ['page' => self::PAGE_PATTERN],
                $cached,
                PostController::class,
            ],
            'b4cms.tags.index' => [$get, 'tags', [], $cached, TagController::class . '@index'],
            'b4cms.tags.show' => [
                $get,
                'tags/{tag}/{page?}',
                ['tag' => self::SLUG_PATTERN, 'page' => self::PAGE_PATTERN],
                $cached,
                TagController::class . '@show',
            ],
            'b4cms.archives' => [
                $get,
                'archives',
                [],
                ['web', 'signed', CacheResponse::class],
                ArchiveController::class,
            ],
            'b4cms.search' => [
                $get,
                'search',
                [],
                ['web', 'throttle:60,1', DoNotCacheResponse::class],
                SearchController::class,
            ],
            'b4cms.sitemap.index' => [$get, 'sitemap-index.xml', [], $cached, SitemapController::class . '@index'],
            'b4cms.sitemap.pages' => [$get, 'sitemap-0.xml', [], $cached, SitemapController::class . '@pages'],
            'b4cms.robots' => [$get, 'robots.txt', [], $cached, MetaController::class . '@robots'],
            'b4cms.llms' => [$get, 'llms.txt', [], $cached, MetaController::class . '@llms'],
            'b4cms.og-image.site' => [$get, 'og.png', [], $cached, OgImageController::class . '@site'],
            'b4cms.og-image.post' => [
                $get,
                '{titleSlug}.png',
                ['titleSlug' => '[^/]+'],
                $cached,
                OgImageController::class . '@post',
            ],
            'b4cms.contents.show' => [
                $get,
                '{slug}',
                ['slug' => self::NESTED_SLUG_PATTERN],
                $cached,
                ContentController::class,
            ],
            'b4cms.posts.show' => [
                $get,
                'blog/{slug}',
                ['slug' => self::SLUG_PATTERN],
                [CacheResponse::class],
                PostPageController::class,
            ],
            'b4cms.pages.show' => [
                $get,
                'docs/{slug}',
                ['slug' => self::NESTED_SLUG_PATTERN],
                [CacheResponse::class],
                PageController::class,
            ],
        ];

        foreach ($expected as $name => $route) {
            self::assertSame($route, $this->describeRoute($name), $name);
        }

        self::assertCount(count($expected), $this->router->getRoutes()->getRoutes());
    }
}
