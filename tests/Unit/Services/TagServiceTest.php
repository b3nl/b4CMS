<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Models\{Post, Tag};
use b4CMS\Services\TagService;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class TagServiceTest extends TestCase
{
    use RefreshDatabase;

    private TagService $tagService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tagService = app(TagService::class);
    }

    public function testGetUsedTagRejectsATagOfDraftsOnly(): void
    {
        $tag = Tag::factory()->create();
        Post::factory()->draft()->hasAttached($tag)->create();

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('No query results for model [' . Tag::class . '] ' . $tag->slug);

        $this->tagService->getUsedTag($tag->slug);
    }

    public function testGetUsedTagReturnsTheTag(): void
    {
        $tag = Tag::factory()->create();
        Post::factory()->hasAttached($tag)->create();

        self::assertTrue($tag->is($this->tagService->getUsedTag($tag->slug)));
    }

    public function testGetUsedTagsReturnsTheTagsOfListedPostsBySlug(): void
    {
        $zebra = Tag::factory()->create(['slug' => 'zebra']);
        $alpha = Tag::factory()->create(['slug' => 'alpha']);
        Post::factory()->hasAttached([$zebra, $alpha])->create();
        Post::factory()->draft()->hasTags(1)->create();
        Tag::factory()->create();

        self::assertSame(['alpha', 'zebra'], $this->tagService->getUsedTags()->pluck('slug')->all());
    }
}
