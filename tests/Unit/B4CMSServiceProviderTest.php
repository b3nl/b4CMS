<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit;

use b4CMS\B4CMSServiceProvider;
use b4CMS\Contracts\{FrontMatterTransformer, PageRenderer};
use b4CMS\Rendering\{BladePageRenderer, InertiaPageRenderer};
use b4CMS\Services\FrontMatterService;
use b4CMS\Tests\Fakes\{FakePageRenderer, SeriesFrontMatterTransformer, UppercasingFrontMatterTransformer};
use b4CMS\Tests\TestCase;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

final class B4CMSServiceProviderTest extends TestCase
{
    public function testAHostViewInItsOwnViewsRendersThroughTheViewMap(): void
    {
        $files = app(Filesystem::class);
        // A name of its own, as parallel test processes share the folder.
        $view = 'page-' . bin2hex(random_bytes(6));
        $path = resource_path("views/{$view}.blade.php");
        $files->put($path, 'Moin {{ $name }}');
        $this->beforeApplicationDestroyed(static function () use ($files, $path): void {
            $files->delete($path);
        });

        self::assertSame([], config('b4cms.views'));
        self::assertNull(config('b4cms.view_prefix'));

        config(['b4cms.views' => ['home' => $view]]);

        self::assertSame(
            'Moin Jane',
            app(BladePageRenderer::class)->render('home', ['name' => 'Jane'])->getContent(),
        );
    }

    public function testTheB4cmsViewNamespaceHoldsTheXmlAndTextDefaults(): void
    {
        foreach (['sitemap.index', 'sitemap.pages', 'meta.robots', 'meta.llms'] as $key) {
            self::assertTrue(view()->exists('b4cms::' . $key), $key);
        }
    }

    public function testTheConfigIsPublishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(B4CMSServiceProvider::class, 'b4cms-config');

        $packageConfig = realpath(dirname(__DIR__, 2) . '/config/b4cms.php');

        self::assertSame([$packageConfig], array_map(realpath(...), array_keys($paths)));
        self::assertSame([config_path('b4cms.php')], array_values($paths));
    }

    public function testTheFrontMatterServiceGetsTheTaggedTransformersInTheirOrder(): void
    {
        app()->tag(
            [UppercasingFrontMatterTransformer::class, SeriesFrontMatterTransformer::class],
            FrontMatterTransformer::TAG,
        );

        self::assertSame(
            ['series' => 'LAUNCH', 'uppercased' => true, 'shapedAsSeries' => true],
            app(FrontMatterService::class)->transformFrontMatter(['series' => 'launch']),
        );
    }

    public function testThePageRendererIsTheBladeRendererAHostMayRebind(): void
    {
        self::assertInstanceOf(BladePageRenderer::class, app(PageRenderer::class));
        self::assertNotSame(app(PageRenderer::class), app(PageRenderer::class));

        $renderer = new FakePageRenderer();
        app()->instance(PageRenderer::class, $renderer);

        self::assertSame($renderer, app(PageRenderer::class));
    }

    public function testThePageRendererIsTheOneTheConfigNames(): void
    {
        config(['b4cms.renderer' => InertiaPageRenderer::class]);

        self::assertInstanceOf(InertiaPageRenderer::class, app(PageRenderer::class));
    }

    public function testTheProviderIsAutoDiscovered(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true);

        self::assertIsArray($composer);
        self::assertSame('b3nl/b4cms', $composer['name'] ?? null);
        self::assertSame(
            ['laravel' => ['providers' => [B4CMSServiceProvider::class]]],
            $composer['extra'] ?? null,
        );
    }

    public function testTheProviderMergesTheDefaultConfig(): void
    {
        self::assertSame('b4cms.', config('b4cms.route_name_prefix'));
        self::assertSame(10, config('b4cms.posts_per_page'));
        self::assertNull(config('b4cms.fonts_path'));
        self::assertSame(BladePageRenderer::class, config('b4cms.renderer'));
        self::assertSame('b4cms/', config('b4cms.inertia_component_prefix'));
    }
}
