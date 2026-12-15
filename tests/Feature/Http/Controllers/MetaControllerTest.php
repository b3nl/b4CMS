<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\Post;
use b4CMS\Routing\ContentRoutes;
use Illuminate\Routing\Router;
use Override;

final class MetaControllerTest extends ControllerTestCase
{
    #[Override]
    protected function registerRoutes(): void
    {
        parent::registerRoutes();

        app(ContentRoutes::class)->sitemap();
        app(ContentRoutes::class)->robots();
        app(ContentRoutes::class)->llms();
        app(Router::class)->getRoutes()->refreshNameLookups();
        app(Router::class)->getRoutes()->refreshActionLookups();
    }

    public function test_a_host_view_replaces_the_default(): void
    {
        config(['b4cms.views' => ['meta.robots' => 'robots-override']]);
        view()->addLocation(dirname(__DIR__, 3) . '/Fixtures/views/host');

        $this->get(route('b4cms.robots'))->assertOk()->assertSee('Disallow: /host', false);
    }

    public function test_llms_lists_the_listed_posts(): void
    {
        config(['b4cms.title' => 'My Blog', 'b4cms.description' => 'About things.']);
        $post = Post::factory()->create(['title' => 'A listed post', 'description' => 'What it says']);
        $draft = Post::factory()->draft()->create(['title' => 'A secret draft']);

        $response = $this->get(route('b4cms.llms'))->assertOk();

        self::assertSame('text/plain; charset=UTF-8', $response->headers->get('Content-Type'));
        $response->assertSee('# My Blog', false)
            ->assertSee('> About things.', false)
            ->assertSee('- [A listed post](' . route('b4cms.contents.show', $post->slug) . '): What it says', false)
            ->assertDontSee($draft->title);
    }

    public function test_robots_allow_everything_and_name_the_sitemap(): void
    {
        $response = $this->get(route('b4cms.robots'))->assertOk();

        self::assertSame('text/plain; charset=UTF-8', $response->headers->get('Content-Type'));
        $response->assertSee("User-agent: *\nAllow: /", false)
            ->assertSee('Sitemap: ' . route('b4cms.sitemap.index'), false);
    }
}
