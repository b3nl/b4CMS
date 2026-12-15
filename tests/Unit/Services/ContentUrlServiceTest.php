<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\MissingContentRouteException;
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Services\ContentUrlService;
use b4CMS\Tests\TestCase;
use Illuminate\Routing\Router;

final class ContentUrlServiceTest extends TestCase
{
    private ContentUrlService $contentUrlService;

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
        $this->contentUrlService = app(ContentUrlService::class);
    }

    public function testAMissingPageRouteThrowsNamingTheRegistration(): void
    {
        $this->expectException(MissingContentRouteException::class);
        $this->expectExceptionMessage('pages()');

        $this->contentUrlService->getPageUrl(Page::factory()->make());
    }

    public function testAMissingPostRouteThrowsNamingTheRegistration(): void
    {
        $this->expectException(MissingContentRouteException::class);
        $this->expectExceptionMessage('postPages()');

        $this->contentUrlService->getPostUrl(Post::factory()->make());
    }

    public function testAPostWithItsOwnOgImageKeepsIt(): void
    {
        $this->addRoute('{titleSlug}.png', 'b4cms.og-image.post');

        self::assertSame(
            '/own.png',
            $this->contentUrlService->getPostOgImageUrl(Post::factory()->make(['og_image' => '/own.png'])),
        );
    }

    public function testAPostWithoutOgImageRoutesHasNoGeneratedOgImage(): void
    {
        self::assertNull($this->contentUrlService->getPostOgImageUrl(Post::factory()->make(['og_image' => null])));
    }

    public function testConstants(): void
    {
        self::assertSame('contents.show', ContentUrlService::CONTENT_ROUTE);
        self::assertSame('home', ContentUrlService::HOME_ROUTE);
        self::assertSame('og-image.post', ContentUrlService::OG_IMAGE_POST_ROUTE);
        self::assertSame('pages.show', ContentUrlService::PAGE_ROUTE);
        self::assertSame('posts.show', ContentUrlService::POST_ROUTE);
        self::assertSame('tags.show', ContentUrlService::TAG_ROUTE);
    }

    public function testGetContentRouteNamesListsTheCombinedRouteFirstWithThePrefix(): void
    {
        self::assertSame(
            ['b4cms.contents.show', 'b4cms.pages.show'],
            $this->contentUrlService->getContentRouteNames(ContentType::PAGE),
        );
        self::assertSame(
            ['b4cms.contents.show', 'b4cms.posts.show'],
            $this->contentUrlService->getContentRouteNames(ContentType::POST),
        );
    }

    public function testTheGeneratedOgImageIsNamedByTheKebabCasedTitle(): void
    {
        $this->addRoute('{titleSlug}.png', 'b4cms.og-image.post');
        $post = Post::factory()->make(['title' => 'Hello World', 'og_image' => null]);

        self::assertSame(url('/hello-world.png'), $this->contentUrlService->getPostOgImageUrl($post));
    }

    public function testTheGeneratedOgImageUrlAndTheTitleSlugAgree(): void
    {
        $this->addRoute('{titleSlug}.png', 'b4cms.og-image.post');
        $post = Post::factory()->make([
            'title' => '🧠✨ My Take on Brian Chesky’s Founder Mode ✨🧠',
            'og_image' => null,
        ]);

        self::assertSame(
            '🧠-✨-my-take-on-brian-cheskys-founder-mode-✨-🧠',
            $this->contentUrlService->getTitleSlug($post),
        );
        self::assertSame(
            route('b4cms.og-image.post', $this->contentUrlService->getTitleSlug($post)),
            $this->contentUrlService->getPostOgImageUrl($post),
        );
    }

    public function testTheHomeUrlFallsBackToTheRootOfTheSite(): void
    {
        self::assertSame(url('/'), $this->contentUrlService->getHomeUrl());
    }

    public function testTheHomeUrlUsesTheHomeRoute(): void
    {
        $this->addRoute('start', 'b4cms.home');

        self::assertSame(url('/start'), $this->contentUrlService->getHomeUrl());
    }

    public function testThePageUrlFallsBackToThePageRoute(): void
    {
        $this->addRoute('p/{slug}', 'b4cms.pages.show');
        $page = Page::factory()->make(['slug' => 'about']);

        self::assertSame(url('/p/about'), $this->contentUrlService->getPageUrl($page));
    }

    public function testThePageUrlUsesTheCombinedRoute(): void
    {
        $this->addRoute('{slug}', 'b4cms.contents.show');
        $this->addRoute('p/{slug}', 'b4cms.pages.show');
        $page = Page::factory()->make(['slug' => 'about']);

        self::assertSame(url('/about'), $this->contentUrlService->getPageUrl($page));
    }

    public function testThePostUrlFallsBackToThePostRoute(): void
    {
        $this->addRoute('posts/{slug}', 'b4cms.posts.show');
        $post = Post::factory()->make(['slug' => 'hello']);

        self::assertSame(url('/posts/hello'), $this->contentUrlService->getPostUrl($post));
    }

    public function testThePostUrlUsesTheCombinedRoute(): void
    {
        $this->addRoute('{slug}', 'b4cms.contents.show');
        $this->addRoute('posts/{slug}', 'b4cms.posts.show');
        $post = Post::factory()->make(['slug' => 'hello']);

        self::assertSame(url('/hello'), $this->contentUrlService->getPostUrl($post));
    }

    public function testTheRouteNamePrefixIsApplied(): void
    {
        self::assertSame('b4cms.tags.show', $this->contentUrlService->getRouteName('tags.show'));

        config()->set('b4cms.route_name_prefix', '');

        self::assertSame('tags.show', $this->contentUrlService->getRouteName('tags.show'));
    }

    public function testTheTagUrlIsNullWithoutTagRoutes(): void
    {
        self::assertNull($this->contentUrlService->getTagUrl(Tag::factory()->make()));
    }

    public function testTheTagUrlUsesTheTagRoute(): void
    {
        $this->addRoute('t/{tag}', 'b4cms.tags.show');

        self::assertSame(url('/t/php'), $this->contentUrlService->getTagUrl(Tag::factory()->make(['slug' => 'php'])));
    }
}
