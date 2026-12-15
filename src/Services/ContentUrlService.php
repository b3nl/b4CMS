<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\MissingContentRouteException;
use b4CMS\Models\{Page, Post, Tag};
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;

/**
 * The one place that builds the URLs of posts, pages, tags, the home page and the generated Open Graph images.
 *
 * The routes are looked up by their names, prefixed with `b4cms.route_name_prefix`, so the package works under any
 * host that registers them (see ContentRoutes).
 */
class ContentUrlService
{
    /**
     * The route that serves posts and pages alike (`ContentRoutes::contents()`), preferred over the separate ones.
     */
    public const string CONTENT_ROUTE = 'contents.show';

    public const string HOME_ROUTE = 'home';

    public const string OG_IMAGE_POST_ROUTE = 'og-image.post';

    public const string PAGE_ROUTE = 'pages.show';

    public const string POST_ROUTE = 'posts.show';

    public const string TAG_ROUTE = 'tags.show';

    public function __construct(
        private readonly Router $router,
        private readonly UrlGenerator $urlGenerator,
        private readonly SlugService $slugService,
    ) {
        // just promotions
    }

    /**
     * Returns the names of the routes that may serve the kind of content: the combined route first, then its own.
     *
     * @param ContentType $type
     *
     * @return string[] The names with the configured prefix.
     */
    public function getContentRouteNames(ContentType $type): array
    {
        return [
            $this->getRouteName(self::CONTENT_ROUTE),
            $this->getRouteName(match ($type) {
                ContentType::PAGE => self::PAGE_ROUTE,
                ContentType::POST => self::POST_ROUTE,
            }),
        ];
    }

    /**
     * Returns the URL of a post or page by its slug, also of one not imported yet (a new draft).
     *
     * The combined route serves it when registered, else the kind's own route.
     *
     * @throws MissingContentRouteException If no route serves the kind.
     *
     * @param ContentType $type
     * @param string $slug
     *
     * @return string
     */
    public function getContentUrl(ContentType $type, string $slug): string
    {
        [$combined, $own] = $this->getContentRouteNames($type);

        return $this->urlGenerator->route(
            match (true) {
                $this->router->has($combined) => $combined,
                $this->router->has($own) => $own,
                default => throw match ($type) {
                    ContentType::PAGE => MissingContentRouteException::forPages($combined, $own),
                    ContentType::POST => MissingContentRouteException::forPosts($combined, $own),
                },
            },
            $slug,
        );
    }

    /**
     * Returns the URL of the home page: its route when registered, else the root of the site.
     *
     * @return string
     */
    public function getHomeUrl(): string
    {
        $name = $this->getRouteName(self::HOME_ROUTE);

        return $this->router->has($name) ? $this->urlGenerator->route($name) : $this->urlGenerator->to('/');
    }

    /**
     * Returns the URL of the page.
     *
     * @param Page $page
     *
     * @throws MissingContentRouteException If no route serves pages.
     *
     * @return string
     */
    public function getPageUrl(Page $page): string
    {
        return $this->getContentUrl(ContentType::PAGE, $page->slug);
    }

    /**
     * Returns the URL of the Open Graph image of the post: the one its front matter names, else the generated one.
     *
     * @param Post $post
     *
     * @return string|null Null if the post names none and no route generates one.
     */
    public function getPostOgImageUrl(Post $post): ?string
    {
        $name = $this->getRouteName(self::OG_IMAGE_POST_ROUTE);

        return $post->og_image ?? ($this->router->has($name)
            ? $this->urlGenerator->route($name, $this->getTitleSlug($post))
            : null);
    }

    /**
     * Returns the URL of the post.
     *
     * @param Post $post
     *
     * @throws MissingContentRouteException If no route serves posts.
     *
     * @return string
     */
    public function getPostUrl(Post $post): string
    {
        return $this->getContentUrl(ContentType::POST, $post->slug);
    }

    /**
     * Returns the name of a route of the package as the host registered it, with the configured prefix.
     *
     * @param string $name
     *
     * @return string
     */
    public function getRouteName(string $name): string
    {
        return config()->string('b4cms.route_name_prefix') . $name;
    }

    /**
     * Returns the URL of the posts filed under the tag.
     *
     * @param Tag $tag
     *
     * @return string|null Null if the host registers no tag routes.
     */
    public function getTagUrl(Tag $tag): ?string
    {
        $name = $this->getRouteName(self::TAG_ROUTE);

        return $this->router->has($name) ? $this->urlGenerator->route($name, $tag->slug) : null;
    }

    /**
     * Returns the kebab-cased title of a post, which names its generated Open Graph image ("🚀-review-of-php").
     *
     * @param Post $post
     *
     * @return string
     */
    public function getTitleSlug(Post $post): string
    {
        return $this->slugService->getKebabSlug($post->title);
    }
}
