<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Exceptions\UnsupportedPageDataException;
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Rendering\PageDataSerializer;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\{Collection, Model};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as BaseCollection;
use stdClass;

final class PageDataSerializerTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;

    private PageDataSerializer $serializer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->serializer = app(PageDataSerializer::class);
    }

    public function testAnUnsupportedModelFailsInsteadOfLeaking(): void
    {
        $this->expectException(UnsupportedPageDataException::class);
        $this->expectExceptionMessage('Illuminate\Database\Eloquent\Model@anonymous');

        $this->serializer->toArray(['bad' => new Collection([new class extends Model
        {
        }])]);
    }

    public function testAnUnsupportedObjectFailsNamingItsType(): void
    {
        $this->expectException(UnsupportedPageDataException::class);
        $this->expectExceptionMessage('[stdClass]');

        $this->serializer->toArray(['bad' => [new stdClass()]]);
    }

    public function testCollectionsBecomeLists(): void
    {
        $tags = Tag::factory()->count(2)->create();

        $result = $this->serializer->toArray([
            'tags' => $tags->keyBy('slug'),
            'base' => new BaseCollection([1, 2]),
        ]);

        self::assertCount(2, (array) data_get($result, 'tags'));
        self::assertTrue(array_is_list((array) data_get($result, 'tags')));
        self::assertSame($tags->first()?->slug, data_get($result, 'tags.0.slug'));
        self::assertSame([1, 2], $result['base']);
    }

    public function testModelsBecomeTheirResources(): void
    {
        $post = Post::factory()->create();
        $page = Page::factory()->create();
        $tag = Tag::factory()->create();

        $result = $this->serializer->toArray(['post' => $post, 'page' => $page, 'tag' => $tag]);

        self::assertSame($post->slug, data_get($result, 'post.slug'));
        self::assertNotNull(data_get($result, 'post.reading_minutes'));
        self::assertSame($page->slug, data_get($result, 'page.slug'));
        self::assertSame(['name', 'slug', 'url'], array_keys((array) data_get($result, 'tag')));
    }

    public function testNestedArraysKeepTheirKeysAndNullAndScalarsStayUnchanged(): void
    {
        $post = Post::factory()->create();

        $result = $this->serializer->toArray([
            'term' => 'php',
            'count' => 3,
            'ratio' => 0.5,
            'flag' => true,
            'newer' => null,
            'archive' => [2026 => ['März' => [$post]]],
        ]);

        self::assertSame('php', $result['term']);
        self::assertSame(3, $result['count']);
        self::assertSame(0.5, $result['ratio']);
        self::assertTrue($result['flag']);
        self::assertNull($result['newer']);
        self::assertSame([2026], array_keys((array) $result['archive']));
        self::assertSame($post->slug, data_get($result, ['archive', 2026, 'März', 0, 'slug']));
    }

    public function testPaginatorItemsBecomeAListEvenWhenKeyed(): void
    {
        $posts = Post::factory()->count(2)->create();
        $paginator = new LengthAwarePaginator($posts->keyBy('slug')->all(), 2, 5);

        $result = $this->serializer->toArray(['posts' => $paginator]);

        self::assertTrue(array_is_list((array) data_get($result, 'posts.data')));
    }

    public function testPaginatorsCarryTheirItemsAndMeta(): void
    {
        $posts = Post::factory()->count(2)->create();
        $paginator = new LengthAwarePaginator($posts, 7, 2, 3);

        $result = $this->serializer->toArray(['posts' => $paginator]);

        self::assertSame(['data', 'meta'], array_keys((array) $result['posts']));
        self::assertSame(
            ['current_page' => 3, 'last_page' => 4, 'per_page' => 2, 'total' => 7],
            data_get($result, 'posts.meta'),
        );
        self::assertSame($posts->first()?->slug, data_get($result, 'posts.data.0.slug'));
        self::assertCount(2, (array) data_get($result, 'posts.data'));
    }
}
