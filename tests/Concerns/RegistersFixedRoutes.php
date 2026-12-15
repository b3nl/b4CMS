<?php

declare(strict_types=1);

namespace b4CMS\Tests\Concerns;

use b4CMS\Routing\ContentRoutes;
use Illuminate\Routing\Router;

/**
 * Registers the routes of a host laid out like the blog.
 *
 * Every route of the package sits at the root, in the blog's order, next to a fixed route of the host's own
 * (`humans.txt`) that takes a slug away from the content.
 */
trait RegistersFixedRoutes
{
    /**
     * Registers the routes in the `web` group under the configured route name prefix.
     *
     * @return void
     */
    protected function registerFixedRoutes(): void
    {
        $router = app(Router::class);
        $contentRoutes = app(ContentRoutes::class);

        $router->middleware('web')->group(static function () use ($router, $contentRoutes): void {
            $contentRoutes->home();
            $contentRoutes->posts();
            $contentRoutes->tags();
            $contentRoutes->archives();
            $contentRoutes->search();
            $router->get('humans.txt', static fn (): string => '')->name('humans');
            $contentRoutes->ogImages();
            $contentRoutes->contents();
        });

        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }
}
