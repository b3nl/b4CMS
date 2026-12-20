<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Resources;

use b4CMS\Http\Resources\TagResourceFactory;
use b4CMS\Models\Tag;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Routing\Router;

final class TagResourceTest extends TestCase
{
    use RegistersFixedRoutes;

    public function testATagResolvesToItsNameSlugAndUrl(): void
    {
        $this->registerFixedRoutes();
        $tag = app(Tag::class, ['attributes' => ['name' => 'PHP Tips', 'slug' => 'php-tips']]);

        self::assertSame(
            ['name' => 'PHP Tips', 'slug' => 'php-tips', 'url' => url('/tags/php-tips')],
            app(TagResourceFactory::class)->make($tag)->resolve(),
        );
    }

    public function testATagWithoutTagRoutesHasNoUrl(): void
    {
        $tag = app(Tag::class, ['attributes' => ['name' => 'PHP', 'slug' => 'php']]);

        self::assertSame(
            ['name' => 'PHP', 'slug' => 'php', 'url' => null],
            app(TagResourceFactory::class)->make($tag)->resolve(),
        );
    }

    public function testTheTagUrlFollowsTheRouteNamePrefix(): void
    {
        config(['b4cms.route_name_prefix' => 'blog.']);
        $router = app(Router::class);
        $router->get('t/{tag}', static fn (): string => '')->name('blog.tags.show');
        $router->getRoutes()->refreshNameLookups();
        $tag = app(Tag::class, ['attributes' => ['name' => 'A', 'slug' => 'a']]);

        self::assertSame(url('/t/a'), app(TagResourceFactory::class)->make($tag)->resolve()['url']);
    }
}
