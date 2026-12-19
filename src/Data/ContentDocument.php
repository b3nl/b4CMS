<?php

declare(strict_types=1);

namespace b4CMS\Data;

use b4CMS\Enums\ContentType;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * A Markdown post or page file, parsed: its front matter and its Markdown body.
 */
final readonly class ContentDocument
{
    /**
     * Creates the document and rejects the states a post cannot have.
     *
     * @throws InvalidArgumentException If the slug or the title is empty, a tag is keyed by an empty slug, a post is
     *     embedded or expands to a page, or only one of the expanded page and its label is set.
     *
     * @param ContentType $type Whether the file is a post or a page.
     * @param string $slug
     * @param string $title
     * @param string $description
     * @param string $author
     * @param CarbonImmutable $publishedAt
     * @param CarbonImmutable|null $modifiedAt
     * @param bool $featured
     * @param bool $draft
     * @param bool $tableOfContents Whether the post is rendered with a table of contents.
     * @param string[] $tags The tag names, keyed by their slugs.
     * @param string|null $ogImage
     * @param string|null $canonicalUrl
     * @param string $body The Markdown body.
     * @param string $sourceFile The file name relative to the content directory.
     * @param bool $embedded Whether the page is only embedded into the host's own pages, without a route of its own.
     * @param string|null $expandedPage The slug of the page that tells the full story, linked from this one.
     * @param string|null $expandedPageLabel The label of the link to the expanded page.
     */
    public function __construct(
        public ContentType $type,
        public string $slug,
        public string $title,
        public string $description,
        public string $author,
        public CarbonImmutable $publishedAt,
        public ?CarbonImmutable $modifiedAt,
        public bool $featured,
        public bool $draft,
        public bool $tableOfContents,
        public array $tags,
        public ?string $ogImage,
        public ?string $canonicalUrl,
        public string $body,
        public string $sourceFile,
        public bool $embedded = false,
        public ?string $expandedPage = null,
        public ?string $expandedPageLabel = null,
    ) {
        if ($slug === '' || $title === '') {
            throw new InvalidArgumentException("A document needs a slug and a title, [{$sourceFile}] has none.");
        }

        if (array_key_exists('', $tags)) {
            throw new InvalidArgumentException("A tag of [{$sourceFile}] has no slug.");
        }

        if ($type === ContentType::POST && ($embedded || $expandedPage !== null)) {
            throw new InvalidArgumentException("The post [{$sourceFile}] can be neither embedded nor expanded.");
        }

        if (($expandedPage === null) !== ($expandedPageLabel === null)) {
            throw new InvalidArgumentException(
                "[{$sourceFile}] needs both an expanded page and its label, or neither.",
            );
        }
    }
}
