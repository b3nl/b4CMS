<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Routing\ContentRoutes;
use Illuminate\Routing\Router;
use Override;
use SimpleXMLElement;

final class SitemapControllerTest extends ControllerTestCase
{
    /**
     * Reads the locations of the sitemap of the pages, with their last modification.
     *
     * @return array<string, string>
     */
    private function getUrls(string $content): array
    {
        $urls = [];
        foreach ((new SimpleXMLElement($content))->url as $url) {
            $urls[(string) $url->loc] = (string) $url->lastmod;
        }

        return $urls;
    }

    #[Override]
    protected function registerRoutes(): void
    {
        parent::registerRoutes();

        app(ContentRoutes::class)->sitemap();
        app(Router::class)->getRoutes()->refreshNameLookups();
        app(Router::class)->getRoutes()->refreshActionLookups();
    }

    public function test_a_listed_page_is_in_the_sitemap_with_its_displayed_date(): void
    {
        $page = Page::factory()->create([
            'published_at' => '2024-01-02 10:00:00',
            'modified_at' => '2024-03-04 10:30:00',
        ]);
        $draft = Page::factory()->draft()->create();

        $urls = $this->getUrls((string) $this->get(route('b4cms.sitemap.pages'))->getContent());

        self::assertSame('2024-03-04T10:30:00+00:00', $urls[route('b4cms.contents.show', $page->slug)]);
        self::assertArrayNotHasKey(route('b4cms.contents.show', $draft->slug), $urls);
    }

    public function test_the_sitemap_index_points_to_the_sitemap_of_the_pages(): void
    {
        $response = $this->get(route('b4cms.sitemap.index'))->assertOk();

        self::assertSame('application/xml; charset=UTF-8', $response->headers->get('Content-Type'));
        $index = new SimpleXMLElement((string) $response->getContent());
        self::assertSame(route('b4cms.sitemap.pages'), (string) $index->sitemap->loc);
    }

    public function test_the_sitemap_lists_the_pages_the_listed_posts_and_their_tags(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->hasAttached($tag)->create(['published_at' => '2024-01-02 10:00:00']);
        $draft = Post::factory()->draft()->create();

        $response = $this->get(route('b4cms.sitemap.pages'))->assertOk();

        self::assertSame('application/xml; charset=UTF-8', $response->headers->get('Content-Type'));
        $urls = $this->getUrls((string) $response->getContent());
        self::assertSame([
            route('b4cms.home') => '',
            route('b4cms.posts.index') => '',
            route('b4cms.tags.index') => '',
            route('b4cms.archives') => '',
            route('b4cms.search') => '',
            route('b4cms.contents.show', $post->slug) => '2024-01-02T10:00:00+00:00',
            route('b4cms.tags.show', $tag->slug) => '',
        ], $urls);
        self::assertArrayNotHasKey(route('b4cms.contents.show', $draft->slug), $urls);
    }

    public function test_the_sitemap_lists_the_pagination_pages_of_the_posts_and_the_tags(): void
    {
        config(['b4cms.posts_per_page' => 2]);
        [$big, $small] = Tag::factory()->count(2)->sequence(['slug' => 'big'], ['slug' => 'small'])->create()->all();
        Post::factory()->count(5)->hasAttached($big)->create();
        Post::factory()->hasAttached($small)->create();
        Post::factory()->draft()->count(2)->hasAttached($small)->create();

        $locations = array_keys($this->getUrls((string) $this->get(route('b4cms.sitemap.pages'))->getContent()));

        self::assertSame(
            [
                route('b4cms.posts.index', ['page' => 2]),
                route('b4cms.posts.index', ['page' => 3]),
                route('b4cms.tags.show', ['tag' => 'big', 'page' => 2]),
                route('b4cms.tags.show', ['tag' => 'big', 'page' => 3]),
            ],
            array_values(array_filter(
                $locations,
                static fn (string $location): bool => preg_match('#/\d+$#', $location) === 1,
            )),
        );
        self::assertNotContains(route('b4cms.posts.index', ['page' => 4]), $locations);
        self::assertNotContains(route('b4cms.tags.show', ['tag' => 'small', 'page' => 2]), $locations);
    }
}
