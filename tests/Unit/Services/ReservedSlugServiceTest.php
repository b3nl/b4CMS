<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Enums\ContentType;
use b4CMS\Services\{ContentUrlService, ReservedSlugService};
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Routing\Router;

final class ReservedSlugServiceTest extends TestCase
{
    use RegistersFixedRoutes;

    private ReservedSlugService $reservedSlugService;

    private Router $router;

    private function addRoute(string $uri, string $name): void
    {
        $this->router->get($uri, static fn (): string => '')->name($name);
        $this->router->getRoutes()->refreshNameLookups();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = app(Router::class);
        $this->reservedSlugService = app(ReservedSlugService::class);
    }

    public function testGetReservedSlugsIsEmptyWithoutARouteServingTheKind(): void
    {
        $this->addRoute('search', 'search');
        $this->addRoute('{slug}', app(ContentUrlService::class)->getRouteName(ContentUrlService::POST_ROUTE));

        self::assertSame([], $this->reservedSlugService->getReservedSlugs(ContentType::PAGE));
        self::assertSame(['search'], $this->reservedSlugService->getReservedSlugs(ContentType::POST));
    }

    public function testGetReservedSlugsReadsTheRoutesAtCallTime(): void
    {
        $this->registerFixedRoutes();

        self::assertNotContains('extra', $this->reservedSlugService->getReservedSlugs(ContentType::POST));

        $this->router->get('/extra/{id}', static fn (): string => '')->name('extra');

        self::assertContains('extra', $this->reservedSlugService->getReservedSlugs(ContentType::POST));
    }

    public function testGetReservedSlugsReturnsTheFirstStaticSegmentOfTheFixedRoutesOnce(): void
    {
        $this->registerFixedRoutes();

        foreach (ContentType::cases() as $type) {
            self::assertSame(
                ['posts', 'tags', 'archives', 'search', 'humans.txt', 'og.png'],
                $this->reservedSlugService->getReservedSlugs($type),
            );
        }
    }

    public function testGetReservedSlugsTakesTheSegmentBelowThePathOfTheContentRoute(): void
    {
        $contentUrlService = app(ContentUrlService::class);
        $this->addRoute('dashboard', 'dashboard');
        $this->addRoute('served', 'served');
        $this->addRoute('served/{id}/edit', 'served.edit');
        $this->addRoute('served/feed.xml', 'served.feed');
        $this->addRoute('servedmore/list', 'servedmore');
        $this->addRoute('served/{slug}', $contentUrlService->getRouteName(ContentUrlService::CONTENT_ROUTE));
        $this->addRoute('pages/{slug}', $contentUrlService->getRouteName(ContentUrlService::PAGE_ROUTE));
        $this->addRoute('served/pages/list', 'served.pages');
        $this->addRoute('pages/list', 'pages.list');

        self::assertSame(['feed.xml', 'pages'], $this->reservedSlugService->getReservedSlugs(ContentType::POST));
        self::assertSame(
            ['feed.xml', 'pages', 'list'],
            $this->reservedSlugService->getReservedSlugs(ContentType::PAGE),
        );
    }

    public function testIsReserved(): void
    {
        $this->registerFixedRoutes();

        self::assertTrue($this->reservedSlugService->isReserved('search', ContentType::POST));
        self::assertTrue($this->reservedSlugService->isReserved('search', ContentType::PAGE));
        self::assertFalse($this->reservedSlugService->isReserved('impressum', ContentType::PAGE));
        self::assertFalse($this->reservedSlugService->isReserved('contents.show', ContentType::PAGE));
        self::assertFalse($this->reservedSlugService->isReserved('', ContentType::PAGE));
        self::assertTrue($this->reservedSlugService->isReserved('tags/php', ContentType::PAGE));
        self::assertTrue($this->reservedSlugService->isReserved('search/help/blog', ContentType::PAGE));
        self::assertFalse($this->reservedSlugService->isReserved('help/search', ContentType::PAGE));
    }
}
