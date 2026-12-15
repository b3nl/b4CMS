<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Page, Post};
use b4CMS\Routing\ContentRoutes;
use Illuminate\Routing\Router;
use Override;
use SimpleXMLElement;

final class SitemapRegisteredRoutesTest extends ControllerTestCase
{
    #[Override]
    protected function registerRoutes(): void
    {
        $router = app(Router::class);
        $contentRoutes = app(ContentRoutes::class);

        $contentRoutes->posts();
        $contentRoutes->tags();
        $router->prefix('blog')->group(static fn () => $contentRoutes->postPages());
        $contentRoutes->pages();
        $contentRoutes->sitemap();

        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }

    public function test_the_default_sitemap_lists_only_the_registered_routes(): void
    {
        $post = Post::factory()->create();
        $page = Page::factory()->create();

        $response = $this->get(route('b4cms.sitemap.pages'))->assertOk();

        $urls = [];
        foreach ((new SimpleXMLElement((string) $response->getContent()))->url as $url) {
            $urls[] = (string) $url->loc;
        }

        self::assertSame(
            [
                url('posts'),
                url('tags'),
                url('blog/' . $post->slug),
                url($page->slug),
            ],
            $urls,
        );
        $response->assertDontSee('archives', false)->assertDontSee('search', false);
    }
}
