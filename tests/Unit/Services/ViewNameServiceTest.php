<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Exceptions\{InvalidViewNameException, UnknownViewKeyException};
use b4CMS\Services\ViewNameService;
use b4CMS\Tests\TestCase;

final class ViewNameServiceTest extends TestCase
{
    private ViewNameService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ViewNameService::class);
    }

    public function testAnOverrideOfAnUnknownKeyThrows(): void
    {
        config(['b4cms.views' => ['post.show' => 'x']]);

        $this->expectException(UnknownViewKeyException::class);
        $this->expectExceptionMessage('b4CMS has no view key "post.show"');

        $this->service->getViewName('home');
    }

    public function testAnOverrideReplacesOnlyItsKey(): void
    {
        config(['b4cms.views' => ['home' => 'blog.start']]);

        self::assertSame('blog.start', $this->service->getViewName('home'));
        self::assertSame('posts.index', $this->service->getViewName('posts.index'));
    }

    public function testAnOverrideThatIsNoViewNameThrows(): void
    {
        config(['b4cms.views' => ['home' => null]]);

        $this->expectException(InvalidViewNameException::class);
        $this->expectExceptionMessage('"home"');

        $this->service->getViewName('home');
    }

    public function testAnUnknownKeyThrows(): void
    {
        $this->expectException(UnknownViewKeyException::class);
        $this->expectExceptionMessage(
            'b4CMS has no view key "post.show"; the keys are: archives, home, meta.llms, meta.robots, pages.show, '
            . 'posts.index, posts.show, search, sitemap.index, sitemap.pages, tags.index, tags.show',
        );

        $this->service->getViewName('post.show');
    }

    public function testEveryPageKeyDefaultsToTheHostsViewOfTheSameName(): void
    {
        foreach (
            ['home', 'posts.index', 'tags.index', 'tags.show', 'archives', 'search', 'posts.show', 'pages.show'] as $key
        ) {
            self::assertSame($key, $this->service->getViewName($key));
        }
    }

    public function testTheTextAndXmlKeysDefaultToThePackagesViews(): void
    {
        foreach (['sitemap.index', 'sitemap.pages', 'meta.robots', 'meta.llms'] as $key) {
            self::assertSame('b4cms::' . $key, $this->service->getViewName($key));
        }
    }
}
