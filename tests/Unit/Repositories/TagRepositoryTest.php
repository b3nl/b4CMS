<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Repositories;

use b4CMS\Models\{Post, Tag};
use b4CMS\Repositories\TagRepository;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class TagRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TagRepository $tagRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tagRepository = app(TagRepository::class);
    }

    public function testDeleteUnusedDeletesTheTagsWithoutPosts(): void
    {
        $used = Tag::factory()->create();
        Post::factory()->draft()->hasAttached($used)->create();
        Tag::factory()->count(2)->create();

        self::assertSame(2, $this->tagRepository->deleteUnused());
        self::assertSame([$used->id], Tag::query()->pluck('id')->all());
    }

    public function testFindUsedBySlug(): void
    {
        $tag = Tag::factory()->create();
        Post::factory()->hasAttached($tag)->create();
        $unused = Tag::factory()->create();

        self::assertTrue($tag->is($this->tagRepository->findUsedBySlug($tag->slug)));
        self::assertNull($this->tagRepository->findUsedBySlug($unused->slug));
    }

    public function testGetIdsCreatingMissingKeepsExistingTagsAndCreatesTheOthers(): void
    {
        $existing = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);

        $ids = $this->tagRepository->getIdsCreatingMissing(['php' => 'php', 'clean-code' => 'Clean Code']);

        $created = Tag::query()->where('slug', 'clean-code')->sole();
        self::assertSame([$existing->id, $created->id], $ids);
        self::assertSame('Clean Code', $created->name);
        self::assertSame('PHP', $existing->refresh()->name);
    }

    public function testGetIdsCreatingMissingLooksTheExistingTagsUpBySlugNotByName(): void
    {
        $existing = Tag::factory()->create(['name' => 'Clean Code', 'slug' => 'clean-code']);

        self::assertSame([$existing->id], $this->tagRepository->getIdsCreatingMissing(['clean-code' => 'Clean Code']));
        self::assertSame(1, Tag::query()->count());
    }

    public function testGetIdsCreatingMissingOfNoTagsIsEmpty(): void
    {
        self::assertSame([], $this->tagRepository->getIdsCreatingMissing([]));
    }

    public function testGetUsedCountsTheListedPostsOfEachTag(): void
    {
        $tag = Tag::factory()->create();
        Post::factory()->count(2)->hasAttached($tag)->create();
        Post::factory()->draft()->hasAttached($tag)->create();

        self::assertSame(2, $this->tagRepository->getUsed()->sole()->posts_count);
    }

    public function testGetUsedIgnoresTagsOfScheduledPosts(): void
    {
        $tag = Tag::factory()->create();
        Post::factory()->scheduled()->hasAttached($tag)->create();

        self::assertCount(0, $this->tagRepository->getUsed());
    }
}
