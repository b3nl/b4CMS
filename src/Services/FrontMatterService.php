<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use b4CMS\Models\{Page, Post};

/**
 * Serves the host's own front matter of a post or page through the host's tagged `FrontMatterTransformer`s.
 */
class FrontMatterService
{
    /**
     * Returns the front matter of the post or page after the tagged transformers, in the order they were tagged.
     *
     * A transformer with keys runs only when the front matter (as the transformers before it left it) has one of them.
     *
     * Content imported before b4CMS kept the front matter has none until the next import: an empty array.
     *
     * @param Page|Post $content
     *
     * @throws InvalidTaggedServiceException When a tagged service is no `FrontMatterTransformer`.
     *
     * @return array<array-key, mixed>
     */
    public function getFrontMatter(Page|Post $content): array
    {
        $frontMatter = $content->front_matter ?? [];

        foreach (app()->tagged(FrontMatterTransformer::TAG) as $transformer) {
            if (!($transformer instanceof FrontMatterTransformer)) {
                throw InvalidTaggedServiceException::forTag(
                    FrontMatterTransformer::TAG,
                    get_debug_type($transformer),
                    FrontMatterTransformer::class,
                );
            }

            if ($this->isTransformedBy($transformer, $frontMatter)) {
                $frontMatter = $transformer->transform($frontMatter);
            }
        }

        return $frontMatter;
    }

    /**
     * Whether the transformer names no keys, or one of its keys is in the front matter.
     *
     * @phpstan-param array<array-key, mixed> $frontMatter
     *
     * @param FrontMatterTransformer $transformer
     * @param mixed[] $frontMatter
     *
     * @return bool
     */
    private function isTransformedBy(FrontMatterTransformer $transformer, array $frontMatter): bool
    {
        $keys = $transformer->getKeys();

        return count($keys) === 0
            || array_any($keys, static fn (string $key): bool => array_key_exists($key, $frontMatter));
    }
}
