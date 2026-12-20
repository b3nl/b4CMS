<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

/**
 * Shapes the host's own front matter of a post or page when it is served, e.g. a page slug into its URL.
 *
 * A host tags the service with `TAG`; b4CMS runs the tagged transformers when it serializes a post or page, in the
 * order they were tagged, each on the result of the one before. A transformer runs only when that front matter has one
 * of its keys (`getKeys()`), or always when it names none. The front matter holds the keys of the file that b4CMS
 * does not reserve (`ContentFileParser::RESERVED_KEYS`), its dates as ISO 8601 strings; what a transformer returns is
 * served as `front_matter`, so it must encode as JSON.
 */
interface FrontMatterTransformer
{
    public const string TAG = 'b4cms.front_matter_transformers';

    /**
     * Returns the front matter keys this transformer shapes; an empty list runs it on every front matter.
     *
     * @return string[]
     */
    public function getKeys(): array;

    /**
     * Returns the front matter as the host serves it; it holds at least one of `getKeys()`, if there are any.
     *
     * @param mixed[] $frontMatter
     *
     * @phpstan-param array<array-key, mixed> $frontMatter
     *
     * @return array<array-key, mixed>
     */
    public function transform(array $frontMatter): array;
}
