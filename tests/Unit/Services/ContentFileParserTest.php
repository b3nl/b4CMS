<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\InvalidContentException;
use b4CMS\Services\ContentFileParser;
use b4CMS\Tests\Fakes\{CountingFrontMatterTransformer, UppercasingFrontMatterTransformer};
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml;

final class ContentFileParserTest extends TestCase
{
    private const string AUTHOR = 'Default Author';

    private const string FILE_NAME = '2024-01-02-My_First Post!.md';

    private ContentFileParser $contentFileParser;

    /**
     * Builds the contents of a post file.
     *
     * @param mixed[] $frontMatter
     * @param string $body
     *
     * @return string
     */
    private function getContents(array $frontMatter, string $body = "Body\n"): string
    {
        return "---\n" . Yaml::dump($frontMatter) . "---\n" . $body;
    }

    /**
     * Returns the smallest valid front matter.
     *
     * @return array<string, mixed>
     */
    private static function getMinimalFrontMatter(): array
    {
        return ['title' => 'A title', 'description' => 'A description', 'pubDatetime' => '2024-01-02T10:00:00Z'];
    }

    /**
     * Front matter that misses a required field or has a field of the wrong type, and the field the error names.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function provideInvalidFrontMatter(): array
    {
        $valid = self::getMinimalFrontMatter();

        return [
            'missing title' => [array_diff_key($valid, ['title' => true]), 'title'],
            'empty title' => [['title' => '  '] + $valid, 'title'],
            'title no string' => [['title' => ['a']] + $valid, 'title'],
            'missing description' => [array_diff_key($valid, ['description' => true]), 'description'],
            'missing pubDatetime' => [array_diff_key($valid, ['pubDatetime' => true]), 'pubDatetime'],
            'pubDatetime no date' => [['pubDatetime' => 'not a date'] + $valid, 'pubDatetime'],
            'pubDatetime a number' => [['pubDatetime' => 2024] + $valid, 'pubDatetime'],
            'modDatetime no date' => [['modDatetime' => 'yesterday-ish'] + $valid, 'modDatetime'],
            'modDatetime a number' => [['modDatetime' => 2024] + $valid, 'modDatetime'],
            'featured no boolean' => [['featured' => 'yes'] + $valid, 'featured'],
            'draft no boolean' => [['draft' => 1] + $valid, 'draft'],
            'toc no boolean' => [['toc' => 'yes'] + $valid, 'toc'],
            'tags no list' => [['tags' => 'php'] + $valid, 'tags'],
            'tag no string' => [['tags' => [['nested']]] + $valid, 'tags'],
            'slug no string' => [['slug' => 42] + $valid, 'slug'],
        ];
    }

    /**
     * Front matter with and without the table of contents flag, and whether it is set.
     *
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function provideTableOfContentsFlags(): array
    {
        $valid = self::getMinimalFrontMatter();

        return [
            'set' => [['toc' => true] + $valid, true],
            'unset' => [['toc' => false] + $valid, false],
            'missing' => [$valid, false],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->contentFileParser = app(ContentFileParser::class);
    }

    public function testDefaultTagValue(): void
    {
        self::assertSame('others', ContentFileParser::DEFAULT_TAG);
    }

    public function testParseAcceptsAFileWithoutBody(): void
    {
        $contents = "---\n" . Yaml::dump(self::getMinimalFrontMatter()) . '---';

        $document = $this->contentFileParser->parse(ContentType::POST, self::FILE_NAME, $contents, self::AUTHOR);

        self::assertSame("\n", $document->body);
    }

    public function testParseIgnoresTheEmbedFlagOfAPost(): void
    {
        $frontMatter = ['embed' => 'not even a boolean'] + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertFalse($document->embedded);
    }

    public function testParseKeepsTheFrontMatterOfAPostNextToItsReservedKeys(): void
    {
        $frontMatter = ['series' => 'Launch', 'author' => 'Jane Doe', 'ogImage' => '/og.png']
            + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame(['series' => 'Launch'], $document->frontMatter);
        self::assertSame('Jane Doe', $document->author);
    }

    public function testParseKeepsTheHostsFrontMatterWithoutTheReservedKeys(): void
    {
        $frontMatter = [
            'expandedPage' => 'help/occurrences',
            'teaser' => ['label' => 'More', 'since' => new DateTimeImmutable('2024-03-04T05:06:07+02:00')],
            'releasedAt' => new DateTimeImmutable('2024-01-02T10:00:00Z'),
            'order' => 3,
            'tags' => ['ignored on a page'],
            'featured' => true,
            'embed' => true,
        ] + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::PAGE,
            'start/01-occurrences.md',
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame([
            'expandedPage' => 'help/occurrences',
            'teaser' => ['label' => 'More', 'since' => '2024-03-04T03:06:07+00:00'],
            'releasedAt' => '2024-01-02T10:00:00+00:00',
            'order' => 3,
        ], $document->frontMatter);
    }

    public function testParseLeavesAPageUnembeddedByDefault(): void
    {
        $document = $this->contentFileParser->parse(
            ContentType::PAGE,
            'about.md',
            $this->getContents(self::getMinimalFrontMatter()),
            self::AUTHOR,
        );

        self::assertFalse($document->embedded);
    }

    public function testParseNamesANestedPageAfterItsFolders(): void
    {
        $document = $this->contentFileParser->parse(
            ContentType::PAGE,
            'Hilfe/Über uns.md',
            $this->getContents(['title' => 'Über uns', 'description' => 'Text', 'pubDatetime' => '2024-01-02']),
            self::AUTHOR,
        );

        self::assertSame('hilfe/über-uns', $document->slug);
        self::assertSame('Hilfe/Über uns.md', $document->sourceFile);
    }

    public function testParseReadsEveryField(): void
    {
        $frontMatter = [
            'slug' => 'custom-slug',
            'title' => ' The title ',
            'description' => 'The description',
            'author' => 'Jane Doe',
            'pubDatetime' => new DateTimeImmutable('2024-01-02T10:00:00+02:00'),
            'modDatetime' => '2024-02-03T04:05:06Z',
            'featured' => true,
            'draft' => true,
            'toc' => true,
            'tags' => ['PHP Architect', 'AI', 'php architect', 2025],
            'ogImage' => '/images/og.png',
            'canonicalURL' => 'https://example.com/post',
        ];

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter, "\n# Body\n\n"),
            self::AUTHOR,
        );

        self::assertSame('custom-slug', $document->slug);
        self::assertSame('The title', $document->title);
        self::assertSame('The description', $document->description);
        self::assertSame('Jane Doe', $document->author);
        self::assertSame('2024-01-02T08:00:00+00:00', $document->publishedAt->toIso8601String());
        self::assertSame('2024-02-03T04:05:06+00:00', $document->modifiedAt?->toIso8601String());
        self::assertTrue($document->featured);
        self::assertTrue($document->draft);
        self::assertTrue($document->tableOfContents);
        self::assertSame(['php-architect' => 'PHP Architect', 'ai' => 'AI', '2025' => '2025'], $document->tags);
        self::assertSame('/images/og.png', $document->ogImage);
        self::assertSame('https://example.com/post', $document->canonicalUrl);
        self::assertSame("# Body\n", $document->body);
        self::assertSame(self::FILE_NAME, $document->sourceFile);
    }

    public function testParseReadsEveryPageFieldAndIgnoresThePostOnlyOnes(): void
    {
        $frontMatter = [
            'title' => 'Impressum',
            'description' => 'Legal notice',
            'pubDatetime' => '2024-01-02T10:00:00Z',
            'modDatetime' => '2024-02-03T04:05:06Z',
            'draft' => true,
            'toc' => true,
            'tags' => ['a'],
            'featured' => 'not even a boolean',
            'author' => 'Jane Doe',
            'ogImage' => '/images/og.png',
            'canonicalURL' => 'https://example.com/page',
        ];

        $document = $this->contentFileParser->parse(
            ContentType::PAGE,
            'Impressum.md',
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame(ContentType::PAGE, $document->type);
        self::assertSame('impressum', $document->slug);
        self::assertSame('Impressum', $document->title);
        self::assertSame('2024-01-02T10:00:00+00:00', $document->publishedAt->toIso8601String());
        self::assertSame('2024-02-03T04:05:06+00:00', $document->modifiedAt?->toIso8601String());
        self::assertTrue($document->draft);
        self::assertTrue($document->tableOfContents);
        self::assertSame(self::AUTHOR, $document->author);
        self::assertSame([], $document->tags);
        self::assertFalse($document->featured);
        self::assertNull($document->ogImage);
        self::assertNull($document->canonicalUrl);
    }

    public function testParseReadsTheEmbeddingOfAPage(): void
    {
        $document = $this->contentFileParser->parse(
            ContentType::PAGE,
            'start/01-occurrences.md',
            $this->getContents(['embed' => true] + self::getMinimalFrontMatter()),
            self::AUTHOR,
        );

        self::assertTrue($document->embedded);
        self::assertSame([], $document->frontMatter);
    }

    /**
     * The parser reads the optional `toc` flag.
     *
     * @param mixed[] $frontMatter
     * @param bool $isSet
     *
     * @return void
     */
    #[DataProvider('provideTableOfContentsFlags')]
    public function testParseReadsTheTableOfContentsFlag(array $frontMatter, bool $isSet): void
    {
        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame($isSet, $document->tableOfContents);
    }

    public function testParseRejectsAFileWithoutFrontMatter(): void
    {
        $this->expectExceptionObject(InvalidContentException::forMissingFrontMatter('posts/' . self::FILE_NAME));

        $this->contentFileParser->parse(ContentType::POST, self::FILE_NAME, "# Just Markdown\n", self::AUTHOR);
    }

    public function testParseRejectsAFrontMatterThatIsNoMapping(): void
    {
        $this->expectExceptionObject(
            InvalidContentException::forUnreadableFrontMatter('posts/' . self::FILE_NAME, 'it is no mapping.'),
        );

        $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            "---\njust a string\n---\nBody",
            self::AUTHOR,
        );
    }

    public function testParseRejectsAnEmbedFlagThatIsNoBoolean(): void
    {
        $this->expectExceptionObject(InvalidContentException::forInvalidField('pages/about.md', 'embed', 'a boolean'));

        $this->contentFileParser->parse(
            ContentType::PAGE,
            'about.md',
            $this->getContents(['embed' => 'yes'] + self::getMinimalFrontMatter()),
            self::AUTHOR,
        );
    }

    /**
     * The parser names the invalid field.
     *
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return void
     */
    #[DataProvider('provideInvalidFrontMatter')]
    public function testParseRejectsInvalidFrontMatter(array $frontMatter, string $field): void
    {
        $this->expectException(InvalidContentException::class);
        $this->expectExceptionMessage('[posts/' . self::FILE_NAME . '] needs [' . $field . ']');

        $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );
    }

    public function testParseRejectsInvalidYaml(): void
    {
        $this->expectException(InvalidContentException::class);
        $this->expectExceptionMessage(
            'The front matter of the file [posts/' . self::FILE_NAME . '] is no valid YAML mapping: ',
        );

        $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            "---\ntitle: [unclosed\n---\nBody",
            self::AUTHOR,
        );
    }

    public function testParseShapesTheHostsFrontMatterWithTheTaggedTransformers(): void
    {
        app()->tag(
            [UppercasingFrontMatterTransformer::class, CountingFrontMatterTransformer::class],
            FrontMatterTransformer::TAG,
        );
        $frontMatter = ['teaser' => 'more', 'releasedAt' => new DateTimeImmutable('2024-01-02T10:00:00Z')]
            + self::getMinimalFrontMatter();

        $document = app(ContentFileParser::class)->parse(
            ContentType::PAGE,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame(
            [
                'teaser' => 'MORE',
                'releasedAt' => '2024-01-02T10:00:00+00:00',
                'uppercased' => true,
                'received' => ['teaser', 'releasedAt', 'uppercased'],
            ],
            $document->frontMatter,
        );
    }

    public function testParseSkipsTagsWithoutSlug(): void
    {
        $frontMatter = ['tags' => ['!!!', 'Clean Code']] + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame(['clean-code' => 'Clean Code'], $document->tags);
    }

    public function testParseTreatsEmptyOptionalStringsAsMissing(): void
    {
        $frontMatter = ['slug' => '', 'author' => ' ', 'modDatetime' => ' ', 'ogImage' => null]
            + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame('2024-01-02-my_first-post', $document->slug);
        self::assertSame(self::AUTHOR, $document->author);
        self::assertNull($document->modifiedAt);
        self::assertNull($document->ogImage);
    }

    public function testParseTrimsTagNames(): void
    {
        $frontMatter = ['tags' => [' Clean Code ']] + self::getMinimalFrontMatter();

        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents($frontMatter),
            self::AUTHOR,
        );

        self::assertSame(['clean-code' => 'Clean Code'], $document->tags);
    }

    public function testParseUsesTheDefaultsOfOptionalFields(): void
    {
        $document = $this->contentFileParser->parse(
            ContentType::POST,
            self::FILE_NAME,
            $this->getContents(self::getMinimalFrontMatter(), ''),
            self::AUTHOR,
        );

        self::assertSame('2024-01-02-my_first-post', $document->slug);
        self::assertSame(self::AUTHOR, $document->author);
        self::assertInstanceOf(CarbonImmutable::class, $document->publishedAt);
        self::assertSame('UTC', $document->publishedAt->getTimezone()->getName());
        self::assertNull($document->modifiedAt);
        self::assertFalse($document->featured);
        self::assertFalse($document->draft);
        self::assertFalse($document->tableOfContents);
        self::assertSame([ContentFileParser::DEFAULT_TAG => ContentFileParser::DEFAULT_TAG], $document->tags);
        self::assertNull($document->ogImage);
        self::assertNull($document->canonicalUrl);
        self::assertSame("\n", $document->body);
    }
}
