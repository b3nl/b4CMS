<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\ContentScaffoldException;
use b4CMS\Services\{ContentFileParser, ContentScaffoldService};
use b4CMS\Tests\Concerns\WritesPostFiles;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\Group;

final class ContentScaffoldServiceTest extends TestCase
{
    use WritesPostFiles;

    /**
     * The publication date of the scaffolds: 23:30 UTC is already the next day in the blog's time zone.
     */
    private const string PUBLISHED_AT = '2026-11-30T23:30:15Z';

    private ContentScaffoldService $contentScaffoldService;

    /**
     * Parses a written post file the way `cms:import` does.
     *
     * @param string $path
     *
     * @return ContentDocument
     */
    private function parse(string $path): ContentDocument
    {
        return app(ContentFileParser::class)->parse(
            ContentType::POST,
            basename($path),
            (string) file_get_contents($path),
            'Author',
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->contentScaffoldService = app(ContentScaffoldService::class);
    }

    #[Group('owasp-A01')]
    public function testAPageTitleCannotEscapeThePagesDirectory(): void
    {
        $this->expectExceptionObject(ContentScaffoldException::forFolderWithoutSlug('..'));

        // Two folders deep, so even a broken check writes into the temporary directory, where it is found.
        try {
            $this->contentScaffoldService->createPage(
                $this->getPagesDirectory() . '/a/b',
                '../../etc/passwd',
                CarbonImmutable::parse(self::PUBLISHED_AT),
            );
        } finally {
            self::assertSame([], app(Filesystem::class)->allFiles($this->getPagesDirectory()));
        }
    }

    #[Group('owasp-A01')]
    public function testATitleCannotEscapeTheContentDirectory(): void
    {
        $directory = $this->getContentDirectory();

        $path = $this->contentScaffoldService->createPost(
            $directory,
            '../../etc/passwd',
            [],
            CarbonImmutable::parse(self::PUBLISHED_AT),
        )->path;

        self::assertSame("{$directory}/2026-12-01-etc-passwd.md", $path);
        self::assertFileExists($path);
        self::assertSame([basename($path)], array_values(array_diff((array) scandir($directory), ['.', '..'])));
    }

    public function testATitleWithQuotesStaysValidYaml(): void
    {
        $title = 'It\'s "quoted": yes';

        $path = $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            $title,
            [],
            CarbonImmutable::parse(self::PUBLISHED_AT),
        )->path;

        self::assertSame($title, $this->parse($path)->title);
    }

    public function testCreatePageRefusesToOverwrite(): void
    {
        $existing = $this->writeRawPageFile('impressum.md', 'Written by hand.');

        try {
            $this->contentScaffoldService->createPage(
                $this->getPagesDirectory(),
                'Impressum',
                CarbonImmutable::parse(self::PUBLISHED_AT),
            );
            self::fail('The existing file was overwritten.');
        } catch (ContentScaffoldException $exception) {
            self::assertSame(
                ContentScaffoldException::forExistingFile($existing)->getMessage(),
                $exception->getMessage(),
            );
        }

        self::assertStringEqualsFile($existing, 'Written by hand.');
    }

    public function testCreatePageRejectsATitleWithoutSlug(): void
    {
        $this->expectExceptionObject(ContentScaffoldException::forTitleWithoutSlug('🧠✨'));

        $this->contentScaffoldService->createPage(
            $this->getPagesDirectory(),
            '🧠✨',
            CarbonImmutable::parse(self::PUBLISHED_AT),
        );
    }

    public function testCreatePageRejectsAnEmptyFolder(): void
    {
        $this->expectExceptionObject(ContentScaffoldException::forFolderWithoutSlug(''));

        $this->contentScaffoldService->createPage(
            $this->getPagesDirectory(),
            '/Impressum',
            CarbonImmutable::parse(self::PUBLISHED_AT),
        );
    }

    public function testCreatePageWritesADraftIntoTheFoldersOfTheTitle(): void
    {
        $draft = $this->contentScaffoldService->createPage(
            $this->getPagesDirectory(),
            'Hilfe / Über uns/ Über den Blog ',
            CarbonImmutable::parse(self::PUBLISHED_AT),
        );
        $document = app(ContentFileParser::class)->parse(
            ContentType::PAGE,
            'hilfe/uber-uns/uber-den-blog.md',
            (string) file_get_contents($draft->path),
            'Author',
        );

        self::assertSame($this->getPagesDirectory() . '/hilfe/uber-uns/uber-den-blog.md', $draft->path);
        self::assertSame('hilfe/uber-uns/uber-den-blog', $draft->slug);
        self::assertSame($draft->slug, $document->slug);
        self::assertSame('Über den Blog', $document->title);
        self::assertStringContainsString("\ntitle: 'Über den Blog'\n", (string) file_get_contents($draft->path));
    }

    public function testCreatePageWritesADraftNamedAfterTheTitle(): void
    {
        $path = $this->contentScaffoldService->createPage(
            $this->getPagesDirectory() . '/',
            'Über mich',
            CarbonImmutable::parse(self::PUBLISHED_AT)->addMicroseconds(123456),
        )->path;

        self::assertSame($this->getPagesDirectory() . '/uber-mich.md', $path);
        self::assertStringEqualsFile(
            $path,
            "---\n"
            . "title: 'Über mich'\n"
            . 'description: ' . ContentScaffoldService::DESCRIPTION_PLACEHOLDER . "\n"
            . "pubDatetime: 2026-12-01T00:30:15+01:00\n"
            . "draft: true\n"
            . "---\n",
        );
    }

    public function testCreateRefusesToOverwrite(): void
    {
        $existing = $this->writeRawPostFile('2026-12-01-hello.md', 'Written by hand.');

        try {
            $this->contentScaffoldService->createPost(
                $this->getContentDirectory() . '/',
                'Hello',
                [],
                CarbonImmutable::parse(self::PUBLISHED_AT),
            );
            self::fail('The existing file was overwritten.');
        } catch (ContentScaffoldException $exception) {
            self::assertSame(
                ContentScaffoldException::forExistingFile($existing)->getMessage(),
                $exception->getMessage(),
            );
        }

        self::assertStringEqualsFile($existing, 'Written by hand.');
    }

    public function testCreateRejectsATitleWithoutSlug(): void
    {
        $this->expectExceptionObject(ContentScaffoldException::forTitleWithoutSlug('🧠✨'));

        $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            '🧠✨',
            [],
            CarbonImmutable::parse(self::PUBLISHED_AT),
        );
    }

    public function testCreateWithoutTagsFilesThePostUnderTheDefaultTag(): void
    {
        $path = $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            'Untagged',
            [],
            CarbonImmutable::parse(self::PUBLISHED_AT),
        )->path;

        self::assertStringNotContainsString('tags', (string) file_get_contents($path));
        self::assertSame(
            [ContentFileParser::DEFAULT_TAG => ContentFileParser::DEFAULT_TAG],
            $this->parse($path)->tags,
        );
    }

    public function testCreateWritesADraftThatImportsWithTheFileNameAsSlug(): void
    {
        $publishedAt = CarbonImmutable::parse(self::PUBLISHED_AT);

        $path = $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            '🚀 Über Shopware',
            ['Shopware', 'PHP'],
            $publishedAt,
        )->path;
        $document = $this->parse($path);

        self::assertSame($this->getContentDirectory() . '/2026-12-01-uber-shopware.md', $path);
        self::assertSame(basename($path, '.md'), $document->slug);
        self::assertSame('🚀 Über Shopware', $document->title);
        self::assertSame(ContentScaffoldService::DESCRIPTION_PLACEHOLDER, $document->description);
        self::assertTrue($document->draft);
        self::assertSame(['shopware' => 'Shopware', 'php' => 'PHP'], $document->tags);
        self::assertTrue($publishedAt->equalTo($document->publishedAt));
        self::assertSame("\n", $document->body);
    }

    public function testCreateWritesTheFrontMatterInTheStyleOfThePosts(): void
    {
        $path = $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            'Hello',
            ['Shopware', 'PHP'],
            CarbonImmutable::parse(self::PUBLISHED_AT)->addMicroseconds(123456),
        )->path;

        self::assertStringEqualsFile(
            $path,
            "---\n"
            . "title: Hello\n"
            . 'description: ' . ContentScaffoldService::DESCRIPTION_PLACEHOLDER . "\n"
            . "pubDatetime: 2026-12-01T00:30:15+01:00\n"
            . "draft: true\n"
            . "tags:\n"
            . "  - Shopware\n"
            . "  - PHP\n"
            . "---\n",
        );
    }

    public function testCreateWritesTheTagsAsAListWhateverTheirKeys(): void
    {
        $path = $this->contentScaffoldService->createPost(
            $this->getContentDirectory(),
            'Keyed',
            [3 => 'Shopware', 7 => 'PHP'],
            CarbonImmutable::parse(self::PUBLISHED_AT),
        )->path;

        self::assertStringContainsString("tags:\n  - Shopware\n  - PHP\n", (string) file_get_contents($path));
    }

    public function testDescriptionPlaceholder(): void
    {
        self::assertSame('TODO', ContentScaffoldService::DESCRIPTION_PLACEHOLDER);
    }

    public function testDraftNotice(): void
    {
        self::assertSame(
            'It is a draft, and drafts are never shown, not even locally: remove "draft: true" to show it at %s',
            ContentScaffoldService::DRAFT_NOTICE,
        );
    }
}
