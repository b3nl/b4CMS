<?php

declare(strict_types=1);

namespace b4CMS\Tests\Concerns;

use b4CMS\Routing\ContentRoutes;
use Illuminate\Routing\Router;

/**
 * Registers the routes of a host that serves its posts and pages apart.
 *
 * The posts and their Open Graph images live under `/blog`, the pages at the root.
 */
trait RegistersSeparateContentRoutes
{
    public const string POSTS_PREFIX = 'blog';

    protected function registerSeparateContentRoutes(): void
    {
        $router = app(Router::class);
        $contentRoutes = app(ContentRoutes::class);

        $router->middleware('web')->prefix(self::POSTS_PREFIX)->group(static function () use ($contentRoutes): void {
            $contentRoutes->ogImages();
            $contentRoutes->postPages();
        });
        $router->middleware('web')->group(static function () use ($contentRoutes): void {
            $contentRoutes->pages();
        });

        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }
}
