<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\Fakes\FakePageRenderer;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Serves the routes of the package as the blog lays them out and records what the controllers render.
 */
abstract class ControllerTestCase extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    protected FakePageRenderer $renderer;

    /**
     * Asserts the page the last request rendered and the names of its data.
     *
     * @param string $page
     * @param string[] $dataKeys
     *
     * @return void
     */
    protected function assertRendered(string $page, array $dataKeys): void
    {
        self::assertSame($page, $this->renderer->getPage());
        self::assertSame($dataKeys, array_keys($this->renderer->getData()));
    }

    protected function registerRoutes(): void
    {
        $this->registerFixedRoutes();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerRoutes();
        $this->renderer = new FakePageRenderer();
        $this->app?->instance(PageRenderer::class, $this->renderer);
    }
}
