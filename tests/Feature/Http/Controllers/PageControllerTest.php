<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\{Page, Post};
use b4CMS\Tests\Concerns\RegistersSeparateContentRoutes;
use Override;
use PHPUnit\Framework\Attributes\Group;

final class PageControllerTest extends ControllerTestCase
{
    use RegistersSeparateContentRoutes;

    private function assertRenderedPage(Page $page): void
    {
        $this->assertRendered('pages.show', ['page']);
        $rendered = $this->renderer->getData()['page'];
        self::assertInstanceOf(Page::class, $rendered);
        self::assertTrue($rendered->is($page));
    }

    #[Override]
    protected function registerRoutes(): void
    {
        $this->registerSeparateContentRoutes();
    }

    public function test_a_page_of_a_sub_folder_renders_under_its_folders(): void
    {
        $page = Page::factory()->create(['slug' => 'help/blog']);

        $this->get('/help/blog')->assertOk()->assertContent('pages.show');

        $this->assertRenderedPage($page);
    }

    public function test_a_page_renders_at_its_slug(): void
    {
        $page = Page::factory()->create(['slug' => 'impressum']);

        $this->get('/impressum')->assertOk();

        $this->assertRenderedPage($page);
    }

    public function test_a_post_is_not_served_as_a_page(): void
    {
        $post = Post::factory()->create();

        $this->get("/{$post->slug}")->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    #[Group('owasp-A01')]
    public function test_a_slug_with_other_characters_is_not_routed(): void
    {
        $this->get('/some.file')->assertNotFound();
        $this->get('/help/../impressum')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_an_embedded_page_is_not_found(): void
    {
        $embedded = Page::factory()->embedded()->create(['slug' => 'start/occurrences']);

        $this->get("/{$embedded->slug}")->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }

    public function test_draft_scheduled_and_unknown_pages_are_not_found(): void
    {
        $draft = Page::factory()->draft()->create();
        $scheduled = Page::factory()->scheduled()->create();

        $this->get("/{$draft->slug}")->assertNotFound();
        $this->get("/{$scheduled->slug}")->assertNotFound();
        $this->get('/unknown')->assertNotFound();

        self::assertNull($this->renderer->getPage());
    }
}
