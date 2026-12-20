<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Models\{Page, Post};
use b4CMS\Services\{ContentDocumentPersister, ReadingTimeService};
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class ContentDocumentPersisterTest extends TestCase
{
    use RefreshDatabase;

    private const string HTML = "<p>Body</p>\n";

    private ContentDocumentPersister $contentDocumentPersister;

    /**
     * Creates a document of the type.
     *
     * @param ContentType $type
     * @param mixed[] $overrides
     *
     * @return ContentDocument
     */
    private function createDocument(ContentType $type, array $overrides = []): ContentDocument
    {
        return app(ContentDocument::class, [...[
            'type' => $type,
            'slug' => 'hello',
            'title' => 'Hello',
            'description' => 'Description',
            'author' => 'Author',
            'publishedAt' => CarbonImmutable::parse('2024-01-02T10:00:00Z'),
            'modifiedAt' => null,
            'featured' => true,
            'draft' => false,
            'tableOfContents' => false,
            'tags' => ['php' => 'PHP'],
            'ogImage' => null,
            'canonicalUrl' => null,
            'body' => "Body\n",
            'sourceFile' => 'hello.md',
        ], ...$overrides]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->contentDocumentPersister = app(ContentDocumentPersister::class);
    }

    public function testPersistCreatesUpdatesAndKeepsAPageAndPersistHtmlStoresItsHtml(): void
    {
        $document = $this->createDocument(ContentType::PAGE);

        self::assertSame('created', $this->contentDocumentPersister->persist($document));
        self::assertSame('', Page::query()->sole()->html);
        self::assertTrue($this->contentDocumentPersister->persistHtml($document, self::HTML));
        self::assertFalse($this->contentDocumentPersister->persistHtml($document, self::HTML));
        self::assertSame('unchanged', $this->contentDocumentPersister->persist($document));
        self::assertSame(
            'updated',
            $this->contentDocumentPersister->persist($this->createDocument(ContentType::PAGE, ['title' => 'Changed'])),
        );

        $page = Page::query()->sole();
        self::assertSame('Changed', $page->title);
        self::assertSame(self::HTML, $page->html);
        self::assertSame(0, Post::query()->count());
    }

    public function testPersistCreatesUpdatesAndKeepsAPostWithItsTagsAndPersistHtmlStoresItsHtml(): void
    {
        $document = $this->createDocument(ContentType::POST);

        self::assertSame('created', $this->contentDocumentPersister->persist($document));
        self::assertSame('', Post::query()->sole()->html);
        self::assertTrue($this->contentDocumentPersister->persistHtml($document, self::HTML));
        self::assertFalse($this->contentDocumentPersister->persistHtml($document, self::HTML));
        self::assertSame('unchanged', $this->contentDocumentPersister->persist($document));
        self::assertSame(
            'updated',
            $this->contentDocumentPersister->persist(
                $this->createDocument(ContentType::POST, ['tags' => ['laravel' => 'Laravel']]),
            ),
        );

        $post = Post::query()->sole();
        self::assertTrue($post->featured);
        self::assertSame(self::HTML, $post->html);
        self::assertSame(app(ReadingTimeService::class)->getMinutes(self::HTML), $post->reading_minutes);
        self::assertSame(['laravel'], $post->tags()->pluck('slug')->all());
        self::assertSame(0, Page::query()->count());
    }

    public function testPersistHtmlStoresTheReadingTimeOfAPostsHtml(): void
    {
        $document = $this->createDocument(ContentType::POST);
        $this->contentDocumentPersister->persist($document);
        $html = '<p>' . str_repeat('word ', 1000) . '</p>';

        self::assertTrue($this->contentDocumentPersister->persistHtml($document, $html));
        self::assertSame(app(ReadingTimeService::class)->getMinutes($html), Post::query()->sole()->reading_minutes);
        self::assertGreaterThan(1, Post::query()->sole()->reading_minutes);
    }

    public function testPersistStoresTheEmbeddingAndTheFrontMatterOfAPage(): void
    {
        $this->contentDocumentPersister->persist($this->createDocument(ContentType::PAGE, [
            'featured' => false,
            'tags' => [],
            'embedded' => true,
            'frontMatter' => ['teaser' => 'More'],
        ]));

        $page = Page::query()->sole();
        self::assertTrue($page->embedded);
        self::assertSame(['teaser' => 'More'], $page->front_matter);
    }

    public function testPersistStoresTheFrontMatterOfAPost(): void
    {
        $this->contentDocumentPersister->persist($this->createDocument(ContentType::POST, [
            'frontMatter' => ['series' => ['name' => 'Launch', 'part' => 2]],
        ]));

        self::assertSame(['series' => ['name' => 'Launch', 'part' => 2]], Post::query()->sole()->front_matter);
    }
}
