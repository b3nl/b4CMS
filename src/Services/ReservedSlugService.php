<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Enums\ContentType;
use Illuminate\Routing\{Route, Router};
use Illuminate\Support\Str;

/**
 * Knows the slugs a fixed route already takes, so no post or page can be published under them.
 *
 * The list is derived from the registered routes, never kept by hand. A content route of the kind (`contents.show`,
 * `posts.show` or `pages.show`) serves `{slug}` below its path, e.g. `/blog/{slug}`; every other route under that
 * path takes the first segment below it (`/blog/feed.xml` takes `feed.xml` from the posts). At the root that
 * includes the host's own routes. The content routes of the kind itself take nothing, but one of the other kind
 * does: posts served under `/blog` take `blog` from pages at the root, whose nested slug `blog/about` they would
 * shadow. A nested page slug is checked by its first folder.
 */
class ReservedSlugService
{
    public function __construct(
        private readonly ContentUrlService $contentUrlService,
        private readonly Router $router,
    ) {
        // just promotions
    }

    /**
     * Returns the first segment of the route's path below the path, or null if the route lies elsewhere.
     *
     * @param Route $route
     * @param string $path A content route's path up to its slug: empty or ending in `/`.
     *
     * @return string|null
     */
    private function getFirstSegmentBelow(Route $route, string $path): ?string
    {
        return str_starts_with($route->uri(), $path)
            ? explode('/', substr($route->uri(), strlen($path)))[0]
            : null;
    }

    /**
     * Returns the paths the content routes of the kind serve their slugs under, e.g. `blog/` (empty: the root).
     *
     * @param string[] $contentRouteNames
     *
     * @return string[]
     */
    private function getPathsOf(array $contentRouteNames): array
    {
        $paths = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if (in_array($route->getName(), $contentRouteNames, true)) {
                $paths[] = Str::beforeLast($route->uri(), '{');
            }
        }

        return $paths;
    }

    /**
     * Returns the slugs the routes registered right now take from the kind of content.
     *
     * @param ContentType $type
     *
     * @return string[] Without duplicates, in the order of the routes.
     */
    public function getReservedSlugs(ContentType $type): array
    {
        $contentRouteNames = $this->contentUrlService->getContentRouteNames($type);
        $slugs = [];

        foreach ($this->getPathsOf($contentRouteNames) as $path) {
            foreach ($this->router->getRoutes()->getRoutes() as $route) {
                $segment = $this->getFirstSegmentBelow($route, $path);

                if ($this->isFixedSegment($segment) && !in_array($route->getName(), $contentRouteNames, true)) {
                    $slugs[] = $segment;
                }
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Is the segment a fixed one, neither missing, empty nor a route parameter?
     *
     * @param string|null $segment
     *
     * @phpstan-assert-if-true string $segment
     *
     * @return bool
     */
    private function isFixedSegment(?string $segment): bool
    {
        return $segment !== null && $segment !== '' && !str_contains($segment, '{');
    }

    /**
     * Is the slug, or the first folder of a nested slug (`tags/php`), taken by a fixed route?
     *
     * @param string $slug
     * @param ContentType $type
     *
     * @return bool
     */
    public function isReserved(string $slug, ContentType $type): bool
    {
        return in_array(explode('/', $slug)[0], $this->getReservedSlugs($type), true);
    }
}
