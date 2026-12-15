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
     * @throws InvalidArgumentException If the slug or the title is empty, or a tag is keyed by an empty slug.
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
    ) {
        if ($slug === '' || $title === '') {
            throw new InvalidArgumentException("A document needs a slug and a title, [{$sourceFile}] has none.");
        }

        if (array_key_exists('', $tags)) {
            throw new InvalidArgumentException("A tag of [{$sourceFile}] has no slug.");
        }
    }
}
