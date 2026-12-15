<?php

declare(strict_types=1);

namespace b4CMS\Routing;

use b4CMS\Exceptions\UnknownRouteKeyException;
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
use b4CMS\Services\ContentUrlService;
use Illuminate\Routing\Router;
use Spatie\ResponseCache\Middlewares\{CacheResponse, DoNotCacheResponse};

/**
 * Registers the routes of the blog, one method per feature, for the host to call from its route file.
 *
 * Each route joins the host's open `prefix()` / `middleware()` group and is named with `b4cms.route_name_prefix`. A
 * host registers either `contents()` or `postPages()` and/or `pages()`, and those last in their group: their `{slug}`
 * would otherwise take the paths of the routes after them.
 */
final readonly class ContentRoutes
{
    // A page in a sub-folder of the pages directory is served under its folders (`help/blog.md` is `/help/blog`).
    private const string NESTED_SLUG_PATTERN = self::SLUG_PATTERN . '(?:/' . self::SLUG_PATTERN . ')*';

    private const string PAGE_PATTERN = '[1-9][0-9]*';

    // The route keys of `all()` in registration order, with the method that registers each; `{slug}` comes last.
    private const array ROUTES = [
        'home' => 'home',
        'posts' => 'posts',
        'tags' => 'tags',
        'archives' => 'archives',
        'search' => 'search',
        'feeds' => 'feeds',
        'sitemap' => 'sitemap',
        'robots' => 'robots',
        'llms' => 'llms',
        'og-images' => 'ogImages',
        'contents' => 'contents',
    ];

    private const string SLUG_PATTERN = '[A-Za-z0-9_-]+';

    public function __construct(private Router $router, private ContentUrlService $contentUrlService)
    {
        // just promotions
    }

    /**
     * Registers every route b4CMS serves at the root, `{slug}` for posts and pages last.
     *
     * The keys are home, posts, tags, archives, search, feeds, sitemap, robots, llms, og-images and contents. The
     * middleware of a key always precedes b4CMS's cache middleware, so a host's answer (a feature flag's 404, say) is
     * never cached and never outlives a switch.
     *
     * @throws UnknownRouteKeyException A key in either argument is unknown; nothing is registered then.
     *
     * @param string[] $except Keys whose routes are skipped.
     * @param string[][] $middleware The host's middleware by key, added to every route of the key.
     *
     * @return void
     */
    public function all(array $except = [], array $middleware = []): void
    {
        foreach ([...$except, ...array_keys($middleware)] as $key) {
            if (!array_key_exists($key, self::ROUTES)) {
                throw UnknownRouteKeyException::forKey((string) $key, array_keys(self::ROUTES));
            }
        }

        foreach (self::ROUTES as $key => $method) {
            if (!in_array($key, $except, true)) {
                $this->registerRoutes($method, $middleware[$key] ?? []);
            }
        }
    }

    /**
     * Registers `archives`: every listed post by year and month.
     *
     * @param string[] $middleware The host's middleware of the route, e.g. its feature flag; it runs before the cache.
     *
     * @return void
     */
    public function archives(array $middleware = []): void
    {
        $this->router->get('archives', ArchiveController::class)
            ->middleware([...$middleware, CacheResponse::class])
            ->name($this->getName('archives'));
    }

    /**
     * Registers `{slug}` for posts and pages alike, a post first; nested page slugs included.
     *
     * @return void
     */
    public function contents(): void
    {
        $this->router->get('{slug}', ContentController::class)
            ->middleware(CacheResponse::class)
            ->where('slug', self::NESTED_SLUG_PATTERN)
            ->name($this->getName(ContentUrlService::CONTENT_ROUTE));
    }

    /**
     * Registers the feeds of the host's `config/feed.php` (spatie/laravel-feed, route names `feeds.<key>`).
     *
     * @return void
     */
    public function feeds(): void
    {
        // spatie/laravel-feed adds `feeds` as a macro, which static analysis cannot see on the router.
        $this->router->middleware([CacheResponse::class])->group(function (): void {
            $this->router->macroCall('feeds', []);
        });
    }

    private function getName(string $name): string
    {
        return $this->contentUrlService->getRouteName($name);
    }

    public function home(): void
    {
        $this->router->get('/', HomeController::class)
            ->middleware(CacheResponse::class)
            ->name($this->getName(ContentUrlService::HOME_ROUTE));
    }

    /**
     * Registers `llms.txt`: the guide for language models and agents.
     *
     * @return void
     */
    public function llms(): void
    {
        $this->router->get('llms.txt', [MetaController::class, 'llms'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('llms'));
    }

    /**
     * Registers the Open Graph images: `og.png` of the site and `{titleSlug}.png` of a post.
     *
     * @return void
     */
    public function ogImages(): void
    {
        $this->router->get('og.png', [OgImageController::class, 'site'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('og-image.site'));
        // As on the former Astro blog: the kebab-cased title, which may contain emoji ("/🚀-review-of-….png").
        $this->router->get('{titleSlug}.png', [OgImageController::class, 'post'])
            ->middleware(CacheResponse::class)
            ->where('titleSlug', '[^/]+')
            ->name($this->getName(ContentUrlService::OG_IMAGE_POST_ROUTE));
    }

    /**
     * Registers `{slug}` for pages only, nested slugs included.
     *
     * @return void
     */
    public function pages(): void
    {
        $this->router->get('{slug}', PageController::class)
            ->middleware(CacheResponse::class)
            ->where('slug', self::NESTED_SLUG_PATTERN)
            ->name($this->getName(ContentUrlService::PAGE_ROUTE));
    }

    /**
     * Registers `{slug}` for posts only.
     *
     * @return void
     */
    public function postPages(): void
    {
        $this->router->get('{slug}', PostPageController::class)
            ->middleware(CacheResponse::class)
            ->where('slug', self::SLUG_PATTERN)
            ->name($this->getName(ContentUrlService::POST_ROUTE));
    }

    /**
     * Registers `posts/{page?}`: every listed post, a page at a time.
     *
     * @return void
     */
    public function posts(): void
    {
        $this->router->get('posts/{page?}', PostController::class)
            ->middleware(CacheResponse::class)
            ->where('page', self::PAGE_PATTERN)
            ->name($this->getName('posts.index'));
    }

    /**
     * Calls the registering method inside a group of the host's middleware, which so precedes the cache middleware.
     *
     * @param string $method
     * @param string[] $middleware
     *
     * @return void
     */
    private function registerRoutes(string $method, array $middleware): void
    {
        $this->router->middleware($middleware)->group(function () use ($method): void {
            $this->{$method}();
        });
    }

    /**
     * Registers `robots.txt`, naming the sitemap.
     *
     * @return void
     */
    public function robots(): void
    {
        $this->router->get('robots.txt', [MetaController::class, 'robots'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('robots'));
    }

    /**
     * Registers `search`: the posts matching the term `q`.
     *
     * @param string[] $middleware The host's middleware of the route, e.g. a throttle; it runs before the cache.
     *
     * @return void
     */
    public function search(array $middleware = []): void
    {
        $this->router->get('search', SearchController::class)
            ->middleware([...$middleware, DoNotCacheResponse::class])
            ->name($this->getName('search'));
    }

    /**
     * Registers `sitemap-index.xml` and `sitemap-0.xml`, the sitemap of the listed content.
     *
     * @return void
     */
    public function sitemap(): void
    {
        $this->router->get('sitemap-index.xml', [SitemapController::class, 'index'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('sitemap.index'));
        $this->router->get('sitemap-0.xml', [SitemapController::class, 'pages'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('sitemap.pages'));
    }

    /**
     * Registers `tags` and `tags/{tag}/{page?}`: the used tags and the posts filed under one.
     *
     * @return void
     */
    public function tags(): void
    {
        $this->router->get('tags', [TagController::class, 'index'])
            ->middleware(CacheResponse::class)
            ->name($this->getName('tags.index'));
        $this->router->get('tags/{tag}/{page?}', [TagController::class, 'show'])
            ->middleware(CacheResponse::class)
            ->where(['tag' => self::SLUG_PATTERN, 'page' => self::PAGE_PATTERN])
            ->name($this->getName('tags.show'));
    }
}
