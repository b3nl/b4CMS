<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Rendering\BladePageRenderer;
use b4CMS\Tests\TestCase;
use Illuminate\Contracts\View\Factory;

final class BladePageRendererTest extends TestCase
{
    private const string VIEWS = __DIR__ . '/../../Fixtures/views';

    private PageRenderer&BladePageRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();

        $views = app(Factory::class);
        $views->addNamespace('custom', self::VIEWS . '/custom');
        $views->addLocation(self::VIEWS . '/host');

        $this->renderer = app(BladePageRenderer::class);
    }

    public function testTheBladeRendererUsesTheViewMap(): void
    {
        $response = $this->renderer->render('home', ['name' => 'Jane']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame("Hello Jane\n", $response->getContent());

        config(['b4cms.views' => ['home' => 'custom::greeting']]);

        self::assertSame("Servus Joe\n", $this->renderer->render('home', ['name' => 'Joe'])->getContent());
    }
}
