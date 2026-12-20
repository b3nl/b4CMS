<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ContentDocumentTest extends TestCase
{
    /**
     * Creates a document.
     *
     * @param mixed[] $overrides
     *
     * @return ContentDocument
     */
    private function createDocument(array $overrides = []): ContentDocument
    {
        return app(ContentDocument::class, [...[
            'type' => ContentType::POST,
            'slug' => 'post',
            'title' => 'Title',
            'description' => 'Description',
            'author' => 'Author',
            'publishedAt' => CarbonImmutable::now(),
            'modifiedAt' => null,
            'featured' => false,
            'draft' => false,
            'tableOfContents' => false,
            'tags' => ['php' => 'PHP'],
            'ogImage' => null,
            'canonicalUrl' => null,
            'body' => "Body\n",
            'sourceFile' => 'post.md',
        ], ...$overrides]);
    }

    /**
     * Impossible documents and the error they raise.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function provideImpossibleDocuments(): array
    {
        return [
            'no slug' => [['slug' => ''], 'A document needs a slug and a title, [post.md] has none.'],
            'no title' => [['title' => ''], 'A document needs a slug and a title, [post.md] has none.'],
            'tag without slug' => [['tags' => ['' => 'Name']], 'A tag of [post.md] has no slug.'],
            'embedded post' => [['embedded' => true], 'The post [post.md] cannot be embedded.'],
        ];
    }

    public function testConstructorKeepsTheEmbeddingAndTheFrontMatterOfAPage(): void
    {
        $document = $this->createDocument([
            'type' => ContentType::PAGE,
            'tags' => [],
            'embedded' => true,
            'frontMatter' => ['teaser' => 'More'],
        ]);

        self::assertTrue($document->embedded);
        self::assertSame(['teaser' => 'More'], $document->frontMatter);
    }

    public function testConstructorKeepsTheValues(): void
    {
        $document = $this->createDocument(['tableOfContents' => true]);

        self::assertSame('post', $document->slug);
        self::assertTrue($document->tableOfContents);
        self::assertSame(['php' => 'PHP'], $document->tags);
        self::assertSame('post.md', $document->sourceFile);
    }

    public function testConstructorLeavesADocumentUnembeddedByDefault(): void
    {
        $document = $this->createDocument();

        self::assertFalse($document->embedded);
        self::assertSame([], $document->frontMatter);
    }

    /**
     * A document in a state the import can never produce is rejected with a message naming the contradiction.
     *
     * @param mixed[] $overrides
     * @param string $message
     *
     * @return void
     */
    #[DataProvider('provideImpossibleDocuments')]
    public function testConstructorRejectsImpossibleDocuments(array $overrides, string $message): void
    {
        $this->expectExceptionObject(new InvalidArgumentException($message));

        $this->createDocument($overrides);
    }
}
