<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Contracts\FrontMatterTransformer;

/**
 * Shapes the host's own front matter of an imported file through the host's tagged `FrontMatterTransformer`s.
 */
class FrontMatterService
{
    /**
     * The host's transformers, in the order they were tagged.
     *
     * @var FrontMatterTransformer[]
     */
    private readonly array $transformers;

    public function __construct(FrontMatterTransformer ...$transformers)
    {
        $this->transformers = $transformers;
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

    /**
     * Returns the front matter after the tagged transformers, in the order they were tagged.
     *
     * A transformer with keys runs only when the front matter (as the transformers before it left it) has one of them.
     *
     * @param mixed[] $frontMatter
     *
     * @phpstan-param array<array-key, mixed> $frontMatter
     *
     * @return array<array-key, mixed>
     */
    public function transformFrontMatter(array $frontMatter): array
    {
        foreach ($this->transformers as $transformer) {
            if ($this->isTransformedBy($transformer, $frontMatter)) {
                $frontMatter = $transformer->transform($frontMatter);
            }
        }

        return $frontMatter;
    }
}
