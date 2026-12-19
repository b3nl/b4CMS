<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Enums\ContentType;
use b4CMS\Events\ContentImported;
use b4CMS\Exceptions\{ContentDirectoryNotFoundException, InvalidContentException};
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Services\{ContentFileParser, ContentImportService, ReadingTimeService};
use b4CMS\Tests\Concerns\{RegistersFixedRoutes, WritesPostFiles};
use b4CMS\Tests\Fakes\PageTitleFencedCodeRenderer;
use b4CMS\Tests\TestCase;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ContentImportServiceTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;
    use WritesPostFiles;

    private ContentImportService $contentImportService;

    /**
     * Valid front matter of a post or page.
     *
     * @param string $title
     *
     * @return array<string, string>
     */
    private function getFrontMatter(string $title = 'Title'): array
    {
        return ['title' => $title, 'description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
    }

    /**
     * The slugs of the fixed routes, as pages and as one post.
     *
     * @return array<string, array{string, bool}>
     */
    public static function provideReservedSlugs(): array
    {
        return [
            'page posts' => ['posts', false],
            'page tags' => ['tags', false],
            'page archives' => ['archives', false],
            'page search' => ['search', false],
            'post tags' => ['tags', true],
        ];
    }

    /**
     * The front matter of the expanded page `help/about` that is not served, and its description.
     *
     * @return array<string, array{array<string, mixed>|null, bool}>
     */
    public static function provideUnservedExpandedPages(): array
    {
        return [
            'missing' => [null, false],
            'draft' => [['draft' => true], false],
            'embedded' => [['embed' => true], false],
            'post' => [[], true],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->contentImportService = app(ContentImportService::class);
    }

    public function testAFailedImportDispatchesContentImported(): void
    {
        Event::fake([ContentImported::class]);
        $this->writeRawPostFile('invalid.md', 'No front matter.');

        try {
            app(ContentImportService::class)->import(...$this->getContentDirectories());
            self::fail('The invalid file was imported.');
        } catch (InvalidContentException) {
            Event::assertDispatchedTimes(ContentImported::class);
        }
    }

    public function testEveryImportDispatchesContentImportedOnceAlsoWithoutChanges(): void
    {
        Event::fake([ContentImported::class]);
        $this->writePostFile('hello.md', $this->getFrontMatter());

        $contentImportService = app(ContentImportService::class);

        $contentImportService->import(...$this->getContentDirectories());
        Event::assertDispatchedTimes(ContentImported::class);
        $result = $contentImportService->import(...$this->getContentDirectories());

        self::assertSame(1, $result->getResult(ContentType::POST)->unchanged);
        Event::assertDispatchedTimes(ContentImported::class, 2);
    }

    public function testImportAcceptsSlugsNoFixedRouteTakes(): void
    {
        $this->writePageFile('impressum.md', $this->getFrontMatter());
        $this->writePageFile('home.md', $this->getFrontMatter());

        $result = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(2, $result->getResult(ContentType::PAGE)->created);
    }

    public function testImportCreatesPostsWithRenderedHtmlAndTags(): void
    {
        $this->writePostFile('first-post.md', [
            'title' => 'First',
            'description' => 'The first post',
            'pubDatetime' => new DateTimeImmutable('2024-01-02T10:00:00Z'),
            'featured' => true,
            'tags' => ['PHP', 'Clean Code'],
        ], "## Hello\n");
        $this->writePostFile('second.md', [
            'title' => 'Second',
            'description' => 'The second post',
            'pubDatetime' => '2024-03-04T10:00:00Z',
            'tags' => ['php'],
        ]);
        $this->writeRawPostFile('notes.txt', 'Not a post.');

        $result = $this->contentImportService->import(
            $this->getDirectoryOf(ContentType::POST, $this->getContentDirectory() . '/'),
            $this->getDirectoryOf(ContentType::PAGE, $this->getPagesDirectory()),
        )->getResult(ContentType::POST);

        self::assertSame([2, 0, 0, 0], [$result->created, $result->updated, $result->unchanged, $result->deleted]);

        $post = Post::query()->where('slug', 'first-post')->firstOrFail();
        self::assertSame('First', $post->title);
        self::assertSame(config('b4cms.author'), $post->author);
        self::assertSame("## Hello\n", $post->body);
        self::assertStringContainsString('<h2 id="hello">Hello', $post->html);
        self::assertTrue($post->featured);
        self::assertSame('first-post.md', $post->source_file);
        self::assertSame(['clean-code', 'php'], $post->tags->pluck('slug')->all());

        self::assertSame(['Clean Code', 'PHP'], Tag::query()->orderBy('name')->pluck('name')->all());
    }

    public function testImportCreatesUpdatesKeepsAndDeletesPagesPerType(): void
    {
        $this->writePageFile(
            'about.md',
            ['draft' => true, 'modDatetime' => '2024-03-04T10:30:00Z', 'toc' => true] + $this->getFrontMatter('About'),
            "## Hi\n",
        );
        $changed = $this->writePageFile('changed.md', $this->getFrontMatter());
        $this->writePageFile('unchanged.md', $this->getFrontMatter());
        $gone = $this->writePageFile('gone.md', $this->getFrontMatter());
        $this->writePostFile('post.md', $this->getFrontMatter());

        $first = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame([1, 0, 0, 0], [
            $first->getResult(ContentType::POST)->created,
            $first->getResult(ContentType::POST)->updated,
            $first->getResult(ContentType::POST)->unchanged,
            $first->getResult(ContentType::POST)->deleted,
        ]);
        self::assertSame([4, 0, 0, 0], [
            $first->getResult(ContentType::PAGE)->created,
            $first->getResult(ContentType::PAGE)->updated,
            $first->getResult(ContentType::PAGE)->unchanged,
            $first->getResult(ContentType::PAGE)->deleted,
        ]);

        $page = Page::query()->where('slug', 'about')->firstOrFail();
        self::assertSame('About', $page->title);
        self::assertSame(ContentType::PAGE, $page->type);
        self::assertSame(config('b4cms.author'), $page->author);
        self::assertSame('about.md', $page->source_file);
        self::assertTrue($page->draft);
        self::assertSame('2024-03-04 10:30:00', $page->modified_at?->format('Y-m-d H:i:s'));
        self::assertStringContainsString('<ul class="table-of-contents">', $page->html);
        $this->assertDatabaseCount('b4cms_post_tag', 1);

        unlink($gone);
        $this->writePageFile('changed.md', ['title' => 'New title'] + $this->getFrontMatter());
        touch($changed, time() + 10);
        $second = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame([0, 0, 1, 0], [
            $second->getResult(ContentType::POST)->created,
            $second->getResult(ContentType::POST)->updated,
            $second->getResult(ContentType::POST)->unchanged,
            $second->getResult(ContentType::POST)->deleted,
        ]);
        self::assertSame([0, 1, 2, 1], [
            $second->getResult(ContentType::PAGE)->created,
            $second->getResult(ContentType::PAGE)->updated,
            $second->getResult(ContentType::PAGE)->unchanged,
            $second->getResult(ContentType::PAGE)->deleted,
        ]);
        self::assertSame(['about', 'changed', 'unchanged'], Page::query()->orderBy('slug')->pluck('slug')->all());
        self::assertSame(1, Post::query()->count());
    }

    public function testImportDeletesEveryPostAndPageOfEmptyDirectories(): void
    {
        $post = Post::factory()->create();
        $page = Page::factory()->create();

        $result = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(1, $result->getResult(ContentType::POST)->deleted);
        self::assertSame(1, $result->getResult(ContentType::PAGE)->deleted);
        $this->assertModelMissing($post);
        $this->assertModelMissing($page);
    }

    public function testImportDeletesPostsWhoseFileIsGoneAndTheirUnusedTags(): void
    {
        $frontMatter = ['description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
        $this->writePostFile('kept.md', ['title' => 'Kept', 'tags' => ['shared']] + $frontMatter);
        $gone = $this->writePostFile('gone.md', ['title' => 'Gone', 'tags' => ['shared', 'only-gone']] + $frontMatter);
        $this->contentImportService->import(...$this->getContentDirectories());

        unlink($gone);
        $result = $this->contentImportService
            ->import(...$this->getContentDirectories())
            ->getResult(ContentType::POST);

        self::assertSame(1, $result->deleted);
        self::assertSame(['kept'], Post::query()->pluck('slug')->all());
        self::assertSame(['shared'], Tag::query()->pluck('slug')->all());
        $this->assertDatabaseCount('b4cms_post_tag', 1);
    }

    public function testImportMovesAFileFromThePostsToThePagesDirectoryAndBack(): void
    {
        $path = $this->writePostFile('moved.md', $this->getFrontMatter());
        $this->contentImportService->import(...$this->getContentDirectories());
        self::assertSame(1, Post::query()->where('slug', 'moved')->count());

        rename($path, $this->getPagesDirectory() . '/moved.md');
        $result = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(
            [1, 1],
            [$result->getResult(ContentType::POST)->deleted, $result->getResult(ContentType::PAGE)->created],
        );
        self::assertSame(0, Post::query()->count());
        self::assertSame(['moved'], Page::query()->pluck('slug')->all());
        $this->assertDatabaseCount('b4cms_contents', 1);

        rename($this->getPagesDirectory() . '/moved.md', $path);
        $back = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(
            [1, 1],
            [$back->getResult(ContentType::POST)->created, $back->getResult(ContentType::PAGE)->deleted],
        );
        self::assertSame(['moved'], Post::query()->pluck('slug')->all());
        self::assertSame(0, Page::query()->count());
    }

    public function testImportOfOneTypeKeepsTheContentOfTheOther(): void
    {
        $post = Post::factory()->create();
        $this->writePageFile('impressum.md', $this->getFrontMatter());

        $result = $this->contentImportService->import(
            $this->getDirectoryOf(ContentType::PAGE, $this->getPagesDirectory()),
        );

        self::assertSame(1, $result->getResult(ContentType::PAGE)->created);
        $this->assertModelExists($post);
        $this->expectExceptionObject(new OutOfBoundsException('The import did not import the posts.'));

        $result->getResult(ContentType::POST);
    }

    public function testImportReadsPagesFromSubFoldersUnderTheirFolders(): void
    {
        $this->writePageFile('help/blog.md', $this->getFrontMatter('Blog'));
        $this->writePageFile('Hilfe/Über uns/Team.md', $this->getFrontMatter('Team'));

        $result = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(2, $result->getResult(ContentType::PAGE)->created);
        $page = Page::query()->where('slug', 'help/blog')->firstOrFail();
        self::assertSame('Blog', $page->title);
        self::assertSame('help/blog.md', $page->source_file);
        self::assertSame(
            ['help/blog', 'hilfe/über-uns/team'],
            Page::query()->orderBy('slug')->pluck('slug')->all(),
        );
    }

    public function testImportReadsPostsOnlyFromTheTopLevel(): void
    {
        $this->writePostFile('top.md', $this->getFrontMatter());
        $this->writePostFile('drafts/nested.md', $this->getFrontMatter());

        $result = $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(1, $result->getResult(ContentType::POST)->created);
        self::assertSame(['top'], Post::query()->pluck('slug')->all());
    }

    public function testImportReadsTheReservedSlugsFromTheRouterAtImportTime(): void
    {
        app(Router::class)->get('extra/{id}', static fn (): string => '')->name('extra');
        $this->writePageFile('extra.md', $this->getFrontMatter());

        $this->expectExceptionObject(InvalidContentException::forReservedSlug('extra', 'pages/extra.md'));

        $this->contentImportService->import(...$this->getContentDirectories());
    }

    public function testImportRejectsAMissingDirectory(): void
    {
        $post = Post::factory()->create();
        $directory = $this->getContentDirectory() . '/missing';

        $this->expectExceptionObject(ContentDirectoryNotFoundException::forDirectory($directory));

        try {
            $this->contentImportService->import(
                $this->getDirectoryOf(ContentType::POST, $directory),
                $this->getDirectoryOf(ContentType::PAGE, $this->getPagesDirectory()),
            );
        } finally {
            $this->assertModelExists($post);
        }
    }

    public function testImportRejectsAMissingPagesDirectory(): void
    {
        $post = Post::factory()->create();
        $directory = $this->getPagesDirectory() . '/missing';

        $this->expectExceptionObject(ContentDirectoryNotFoundException::forDirectory($directory));

        try {
            $this->contentImportService->import(
                $this->getDirectoryOf(ContentType::POST, $this->getContentDirectory()),
                $this->getDirectoryOf(ContentType::PAGE, $directory),
            );
        } finally {
            $this->assertModelExists($post);
        }
    }

    public function testImportRejectsANestedPageUnderAFixedRoute(): void
    {
        $this->writePageFile('tags/php.md', $this->getFrontMatter());

        $this->expectExceptionObject(InvalidContentException::forReservedSlug('tags/php', 'pages/tags/php.md'));

        $this->contentImportService->import(...$this->getContentDirectories());
    }

    public function testImportRejectsAPageSlugTakenByAPostWithoutTouchingTheDatabase(): void
    {
        $post = Post::factory()->create();
        $this->writePostFile('shared-post.md', ['slug' => 'shared'] + $this->getFrontMatter());
        $this->writePageFile('shared-page.md', ['slug' => 'shared'] + $this->getFrontMatter());

        $this->expectExceptionObject(
            InvalidContentException::forDuplicateSlug('shared', 'pages/shared-page.md', 'posts/shared-post.md'),
        );

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    #[DataProvider('provideReservedSlugs')]
    public function testImportRejectsAReservedSlugWithoutTouchingTheDatabase(string $slug, bool $isPost): void
    {
        $post = Post::factory()->create();
        $fileName = $slug . '.md';

        if ($isPost) {
            $this->writePostFile($fileName, $this->getFrontMatter());
        } else {
            $this->writePageFile($fileName, $this->getFrontMatter());
        }

        $qualifiedFileName = ($isPost ? 'posts/' : 'pages/') . $fileName;
        $this->expectExceptionObject(InvalidContentException::forReservedSlug($slug, $qualifiedFileName));

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    /**
     * A page may only expand to a page that is served, and the import then touches nothing.
     *
     * @param mixed[]|null $frontMatter The front matter of `help/about` besides the required fields; null: no file.
     * @param bool $isPost
     *
     * @return void
     */
    #[DataProvider('provideUnservedExpandedPages')]
    public function testImportRejectsAnExpandedPageThatIsNotServedWithoutTouchingTheDatabase(
        ?array $frontMatter,
        bool $isPost,
    ): void {
        $post = Post::factory()->create();
        $this->writePageFile(
            'start/01-feature.md',
            ['embed' => true, 'expandedPage' => 'help/about', 'expandedPageLabel' => 'About'] + $this->getFrontMatter(),
        );

        if ($frontMatter !== null && $isPost) {
            $this->writePostFile('about.md', ['slug' => 'help/about'] + $this->getFrontMatter());
        } elseif ($frontMatter !== null) {
            $this->writePageFile('help/about.md', $frontMatter + $this->getFrontMatter());
        }

        $this->expectExceptionObject(
            InvalidContentException::forUnknownExpandedPage('help/about', 'pages/start/01-feature.md'),
        );

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    public function testImportRejectsAnInvalidFileWithoutTouchingTheDatabase(): void
    {
        $post = Post::factory()->create();
        $this->writePostFile('valid.md', ['title' => 'Post', 'description' => 'Text', 'pubDatetime' => '2024-01-02']);
        $this->writeRawPostFile('invalid.md', 'No front matter.');

        $this->expectExceptionObject(InvalidContentException::forMissingFrontMatter('posts/invalid.md'));

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    public function testImportRejectsAnInvalidPageWithoutTouchingTheDatabase(): void
    {
        $post = Post::factory()->create();
        $this->writePostFile('valid.md', $this->getFrontMatter());
        $this->writeRawPageFile('invalid.md', 'No front matter.');

        $this->expectExceptionObject(InvalidContentException::forMissingFrontMatter('pages/invalid.md'));

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    public function testImportRejectsTwoFilesWithTheSameSlugWithoutTouchingTheDatabase(): void
    {
        $post = Post::factory()->create();
        $frontMatter = ['title' => 'Post', 'description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
        $this->writePostFile('a.md', ['slug' => 'same'] + $frontMatter);
        $this->writePostFile('b.md', ['slug' => 'same'] + $frontMatter);

        $this->expectExceptionObject(InvalidContentException::forDuplicateSlug('same', 'posts/b.md', 'posts/a.md'));

        try {
            $this->contentImportService->import(...$this->getContentDirectories());
        } finally {
            $this->assertModelExists($post);
            $this->assertDatabaseCount('b4cms_contents', 1);
        }
    }

    public function testImportRejectsTwoPagesOfDifferentFoldersWithTheSameSlug(): void
    {
        $this->writePageFile('a/page.md', ['slug' => 'same'] + $this->getFrontMatter());
        $this->writePageFile('b/page.md', ['slug' => 'same'] + $this->getFrontMatter());

        $this->expectExceptionObject(
            InvalidContentException::forDuplicateSlug('same', 'pages/b/page.md', 'pages/a/page.md'),
        );

        $this->contentImportService->import(...$this->getContentDirectories());
    }

    public function testImportRendersFencedCodeRenderersOnceEveryPostAndPageIsSaved(): void
    {
        app()->tag([PageTitleFencedCodeRenderer::class], FencedCodeRenderer::TAG);
        $this->writePageFile('about.md', $this->getFrontMatter('About'), "```title\nzebra\n```\n");
        $this->writePageFile('zebra.md', $this->getFrontMatter('Zebra'));

        $first = $this->contentImportService->import(...$this->getContentDirectories())->getResult(ContentType::PAGE);

        self::assertSame([2, 0, 0], [$first->created, $first->updated, $first->unchanged]);
        self::assertSame("<p>Zebra</p>\n", Page::query()->where('slug', 'about')->firstOrFail()->html);

        $this->writePageFile('zebra.md', $this->getFrontMatter('Striped'));
        $second = $this->contentImportService->import(...$this->getContentDirectories())->getResult(ContentType::PAGE);

        self::assertSame([0, 2, 0], [$second->created, $second->updated, $second->unchanged]);
        self::assertSame("<p>Striped</p>\n", Page::query()->where('slug', 'about')->firstOrFail()->html);
    }

    public function testImportRendersTheTableOfContentsOfFlaggedPosts(): void
    {
        $frontMatter = ['title' => 'Post', 'description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
        $this->writePostFile('flagged.md', ['toc' => true] + $frontMatter, "## Section\n");
        $this->writePostFile('unflagged.md', $frontMatter, "## Section\n");

        $this->contentImportService->import(...$this->getContentDirectories());

        $flagged = Post::query()->where('slug', 'flagged')->firstOrFail();
        $unflagged = Post::query()->where('slug', 'unflagged')->firstOrFail();
        self::assertStringContainsString('<ul class="table-of-contents">', $flagged->html);
        self::assertStringNotContainsString('table-of-contents', $unflagged->html);
    }

    public function testImportStoresTheDraftFlagTheModificationDateTheOgImageAndTheCanonicalUrl(): void
    {
        $this->writePostFile('full.md', [
            ...$this->getFrontMatter('Full'),
            'draft' => true,
            'modDatetime' => '2024-02-03T11:00:00Z',
            'ogImage' => '/images/blog/full.png',
            'canonicalURL' => 'https://example.com/full',
        ]);

        $this->contentImportService->import(...$this->getContentDirectories());

        $post = Post::query()->where('slug', 'full')->sole();
        self::assertTrue($post->draft);
        self::assertSame('2024-02-03 11:00:00', $post->modified_at?->format('Y-m-d H:i:s'));
        self::assertSame('/images/blog/full.png', $post->og_image);
        self::assertSame('https://example.com/full', $post->canonical_url);
    }

    public function testImportStoresTheEmbeddingOfAPage(): void
    {
        $this->writePageFile('help/about.md', $this->getFrontMatter('About'));
        $this->writePageFile(
            'start/01-feature.md',
            ['embed' => true, 'expandedPage' => 'help/about', 'expandedPageLabel' => 'About us']
                + $this->getFrontMatter(),
        );

        $this->contentImportService->import(...$this->getContentDirectories());

        $page = Page::query()->where('slug', 'start/01-feature')->sole();
        self::assertTrue($page->embedded);
        self::assertSame('help/about', $page->expanded_page);
        self::assertSame('About us', $page->expanded_page_label);
        self::assertFalse(Page::query()->where('slug', 'help/about')->sole()->embedded);
    }

    public function testImportStoresTheModificationDateOfAPage(): void
    {
        $this->writePageFile('about.md', ['modDatetime' => '2024-02-03T04:05:06Z'] + $this->getFrontMatter());

        $this->contentImportService->import(...$this->getContentDirectories());

        $page = Page::query()->where('slug', 'about')->firstOrFail();
        self::assertSame('2024-02-03 04:05:06', $page->modified_at?->utc()->format('Y-m-d H:i:s'));
    }

    public function testImportStoresTheReadingTime(): void
    {
        $frontMatter = ['title' => 'Post', 'description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
        $words = implode(' ', array_fill(0, ReadingTimeService::WORDS_PER_MINUTE * 2 + 1, 'word'));
        $this->writePostFile('long.md', $frontMatter, "$words\n");

        $this->contentImportService->import(...$this->getContentDirectories());

        self::assertSame(3, Post::query()->where('slug', 'long')->firstOrFail()->reading_minutes);
    }

    public function testImportUpdatesChangedPostsAndKeepsUnchangedOnes(): void
    {
        $frontMatter = ['title' => 'Post', 'description' => 'Text', 'pubDatetime' => '2024-01-02T10:00:00Z'];
        foreach (['changed.md', 'unchanged.md', 'untouched.md', 'tagged.md', 'retagged.md'] as $fileName) {
            $this->writePostFile($fileName, $frontMatter);
        }
        $this->contentImportService->import(...$this->getContentDirectories());
        $changed = Post::query()->where('slug', 'changed')->firstOrFail();

        $this->writePostFile('changed.md', ['title' => 'New title'] + $frontMatter);
        $this->writePostFile('tagged.md', ['tags' => [ContentFileParser::DEFAULT_TAG, 'laravel']] + $frontMatter);
        $this->writePostFile('retagged.md', ['tags' => ['laravel']] + $frontMatter);
        $result = $this->contentImportService
            ->import(...$this->getContentDirectories())
            ->getResult(ContentType::POST);

        self::assertSame([0, 3, 2, 0], [$result->created, $result->updated, $result->unchanged, $result->deleted]);
        self::assertSame('New title', $changed->refresh()->title);
        self::assertSame(5, Post::query()->count());
        self::assertSame(['laravel', 'others'], Tag::query()->orderBy('slug')->pluck('slug')->all());
    }
}
