<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Exceptions\InvalidRendererException;
use b4CMS\Rendering\{BladePageRenderer, InertiaPageRenderer, PageRendererResolver};
use b4CMS\Tests\TestCase;
use stdClass;

final class PageRendererResolverTest extends TestCase
{
    public function testResolveAnswersANewRendererOfTheConfiguredClass(): void
    {
        $resolver = app(PageRendererResolver::class);

        self::assertInstanceOf(BladePageRenderer::class, $resolver->resolve());
        self::assertNotSame($resolver->resolve(), $resolver->resolve());

        config(['b4cms.renderer' => InertiaPageRenderer::class]);

        self::assertInstanceOf(InertiaPageRenderer::class, $resolver->resolve());
    }

    public function testResolveRefusesAClassThatIsNoPageRenderer(): void
    {
        config(['b4cms.renderer' => stdClass::class]);

        $this->expectExceptionObject(InvalidRendererException::forClass(stdClass::class));

        app(PageRendererResolver::class)->resolve();
    }
}
