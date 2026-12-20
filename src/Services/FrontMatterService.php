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
     * Returns the front matter of the post or page after every tagged transformer, in the order they were tagged.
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

            $frontMatter = $transformer->transform($frontMatter);
        }

        return $frontMatter;
    }
}
