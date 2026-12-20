<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

/**
 * Shapes the host's own front matter of a post or page when it is imported, e.g. two keys into one object.
 *
 * A host tags the service with `TAG`; b4CMS runs the tagged transformers when it parses a file, in the order they were
 * tagged, each on the result of the one before. A transformer runs only when that front matter has one of its keys
 * (`getKeys()`), or always when it names none. The front matter holds the keys of the file that b4CMS does not reserve
 * (`ContentFileParser::RESERVED_KEYS`), its dates as ISO 8601 strings; what a transformer returns is stored and served
 * as `front_matter` as it is, so it must encode as JSON. Whatever depends on the request or on other content (a URL,
 * whether a linked page is published) is the renderer's to resolve, not the transformer's.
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
     * Returns the front matter as the host stores it; it holds at least one of `getKeys()`, if there are any.
     *
     * @param mixed[] $frontMatter
     *
     * @phpstan-param array<array-key, mixed> $frontMatter
     *
     * @return array<array-key, mixed>
     */
    public function transform(array $frontMatter): array;
}
