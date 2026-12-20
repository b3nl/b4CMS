<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\InvalidContentException;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Parses a Markdown post or page file — a YAML front matter block followed by the Markdown body — into a document.
 *
 * The front matter keeps the field names of the former Astro blog: `title`, `description`, `pubDatetime`, and the
 * optional `slug`, `author`, `modDatetime`, `featured`, `draft`, `tags`, `ogImage` and `canonicalURL` — plus `toc`,
 * which renders the post with a table of contents. A page reads `title`, `description`, `pubDatetime`, `slug`,
 * `modDatetime`, `draft` and `toc`, plus the page-only `embed`: its author is the default one and it has no tags, no
 * `featured` flag, no `ogImage` and no `canonicalURL`.
 *
 * Every other key is the host's own front matter: kept as it is, for posts and pages alike, with dates as ISO 8601
 * strings. b4CMS never reads it; the host's `FrontMatterTransformer`s shape it when a post or page is served.
 */
class ContentFileParser
{
    /**
     * The tag a post without tags is filed under.
     */
    public const string DEFAULT_TAG = 'others';

    /**
     * Splits a file into its front matter block and its body.
     */
    private const string FRONT_MATTER_PATTERN = '/\A---\R(?<frontMatter>.*?)\R---(?:\R(?<body>.*))?\z/s';

    /**
     * The front matter keys b4CMS reads itself, for either type; a host's front matter cannot use them.
     */
    public const array RESERVED_KEYS = [
        'author',
        'canonicalURL',
        'description',
        'draft',
        'embed',
        'featured',
        'modDatetime',
        'ogImage',
        'pubDatetime',
        'slug',
        'tags',
        'title',
        'toc',
    ];

    public function __construct(
        private readonly FrontMatterService $frontMatterService,
        private readonly SlugService $slugService,
    ) {
        // just promotions
    }

    /**
     * Reads the front matter block as a YAML mapping.
     *
     * @throws InvalidContentException If the block is no valid YAML mapping.
     *
     * @param string $fileName
     * @param string $yaml
     *
     * @return array<mixed>
     */
    private function getFrontMatter(string $fileName, string $yaml): array
    {
        try {
            $frontMatter = Yaml::parse($yaml, Yaml::PARSE_DATETIME);
        } catch (ParseException $exception) {
            throw InvalidContentException::forUnreadableFrontMatter($fileName, $exception->getMessage());
        }

        if (!is_array($frontMatter)) {
            throw InvalidContentException::forUnreadableFrontMatter($fileName, 'it is no mapping.');
        }

        return $frontMatter;
    }

    /**
     * Returns the host's own front matter, as the host's tagged transformers shape it.
     *
     * That is every key b4CMS does not reserve, its dates (at any depth) as ISO 8601.
     *
     * @param mixed[] $frontMatter
     *
     * @return array<array-key, mixed>
     */
    private function getHostFrontMatter(array $frontMatter): array
    {
        return $this->frontMatterService->transformFrontMatter(
            $this->toJsonSafe(array_diff_key($frontMatter, array_flip(self::RESERVED_KEYS))),
        );
    }

    /**
     * Reads an optional date: an unquoted YAML timestamp or a quoted date string; an empty string counts as missing.
     *
     * @throws InvalidContentException If the value is no date.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return CarbonImmutable|null
     */
    private function getOptionalDate(string $fileName, array $frontMatter, string $field): ?CarbonImmutable
    {
        $value = $frontMatter[$field] ?? null;
        $date = null;

        if ($value instanceof DateTimeInterface) {
            $date = CarbonImmutable::instance($value);
        } elseif (is_string($value) && trim($value) !== '') {
            try {
                $date = CarbonImmutable::parse($value);
            } catch (Throwable) {
                throw InvalidContentException::forInvalidField($fileName, $field, 'a date');
            }
        } elseif ($value !== null && !is_string($value)) {
            throw InvalidContentException::forInvalidField($fileName, $field, 'a date');
        }

        return $date?->utc();
    }

    /**
     * Reads an optional, non-empty string.
     *
     * @throws InvalidContentException If the value is no string.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return string|null
     */
    private function getOptionalString(string $fileName, array $frontMatter, string $field): ?string
    {
        $value = $frontMatter[$field] ?? null;

        if ($value !== null && !is_string($value)) {
            throw InvalidContentException::forInvalidField($fileName, $field, 'a string');
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Reads a required date.
     *
     * @throws InvalidContentException If the date is missing or no date.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return CarbonImmutable
     */
    private function getRequiredDate(string $fileName, array $frontMatter, string $field): CarbonImmutable
    {
        return $this->getOptionalDate($fileName, $frontMatter, $field)
            ?? throw InvalidContentException::forInvalidField($fileName, $field, 'a date');
    }

    /**
     * Reads a required, non-empty string.
     *
     * @throws InvalidContentException If the string is missing or empty.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return string
     */
    private function getRequiredString(string $fileName, array $frontMatter, string $field): string
    {
        return $this->getOptionalString($fileName, $frontMatter, $field)
            ?? throw InvalidContentException::forInvalidField($fileName, $field, 'a non-empty string');
    }

    /**
     * Reads the tags, keyed by their slugs; the first spelling of a slug wins.
     *
     * @throws InvalidContentException If the tags are no list of strings.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     *
     * @return array<string, string>
     */
    private function getTags(string $fileName, array $frontMatter): array
    {
        $names = $frontMatter['tags'] ?? [self::DEFAULT_TAG];

        if (!is_array($names)) {
            throw InvalidContentException::forInvalidField($fileName, 'tags', 'a list of strings');
        }

        $tags = [];

        foreach ($names as $name) {
            if (!is_string($name) && !is_int($name)) {
                throw InvalidContentException::forInvalidField($fileName, 'tags', 'a list of strings');
            }

            $slug = $this->slugService->getKebabSlug((string) $name);

            if ($slug !== '' && !array_key_exists($slug, $tags)) {
                $tags[$slug] = trim((string) $name);
            }
        }

        return $tags;
    }

    /**
     * Is the boolean flag set? A missing flag is not.
     *
     * @throws InvalidContentException If the flag is no boolean.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $field
     *
     * @return bool
     */
    private function isFlagSet(string $fileName, array $frontMatter, string $field): bool
    {
        $value = $frontMatter[$field] ?? false;

        if (!is_bool($value)) {
            throw InvalidContentException::forInvalidField($fileName, $field, 'a boolean');
        }

        return $value;
    }

    /**
     * Parses the contents of a post or page file.
     *
     * @throws InvalidContentException If the front matter is missing, unreadable or lacks a required field.
     *
     * @param ContentType $type
     * @param string $fileName The file path relative to the content directory, e.g. `my-post.md` or `help/blog.md`.
     * @param string $contents
     * @param string $defaultAuthor The author of a post without an `author` field, and of every page.
     *
     * @return ContentDocument
     */
    public function parse(
        ContentType $type,
        string $fileName,
        string $contents,
        string $defaultAuthor,
    ): ContentDocument {
        $sourceFile = $fileName;
        $fileName = $type->getQualifiedFileName($sourceFile);

        if (preg_match(self::FRONT_MATTER_PATTERN, $contents, $matches) !== 1) {
            throw InvalidContentException::forMissingFrontMatter($fileName);
        }

        $frontMatter = $this->getFrontMatter($fileName, $matches['frontMatter']);
        $slug = $this->getOptionalString($fileName, $frontMatter, 'slug')
            ?? $this->slugService->getSlugForFilePath(Str::beforeLast($sourceFile, '.'));

        $isPost = $type === ContentType::POST;

        return app(ContentDocument::class, [
            'type' => $type,
            'slug' => $slug,
            'title' => $this->getRequiredString($fileName, $frontMatter, 'title'),
            'description' => $this->getRequiredString($fileName, $frontMatter, 'description'),
            'author' => ($isPost ? $this->getOptionalString($fileName, $frontMatter, 'author') : null)
                ?? $defaultAuthor,
            'publishedAt' => $this->getRequiredDate($fileName, $frontMatter, 'pubDatetime'),
            'modifiedAt' => $this->getOptionalDate($fileName, $frontMatter, 'modDatetime'),
            'featured' => $isPost && $this->isFlagSet($fileName, $frontMatter, 'featured'),
            'draft' => $this->isFlagSet($fileName, $frontMatter, 'draft'),
            'tableOfContents' => $this->isFlagSet($fileName, $frontMatter, 'toc'),
            'tags' => $isPost ? $this->getTags($fileName, $frontMatter) : [],
            'ogImage' => $isPost ? $this->getOptionalString($fileName, $frontMatter, 'ogImage') : null,
            'canonicalUrl' => $isPost ? $this->getOptionalString($fileName, $frontMatter, 'canonicalURL') : null,
            'body' => trim($matches['body'] ?? '') . "\n",
            'sourceFile' => $sourceFile,
            'embedded' => !$isPost && $this->isFlagSet($fileName, $frontMatter, 'embed'),
            'frontMatter' => $this->getHostFrontMatter($frontMatter),
        ]);
    }

    /**
     * Turns the dates of a YAML value into ISO 8601 strings in UTC, at any depth; every other value stays.
     *
     * @param mixed[] $values
     *
     * @return array<array-key, mixed>
     */
    private function toJsonSafe(array $values): array
    {
        array_walk_recursive($values, static function (mixed &$value): void {
            if ($value instanceof DateTimeInterface) {
                $value = CarbonImmutable::instance($value)->utc()->toIso8601String();
            }
        });

        return $values;
    }
}
