<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FrontMatterTransformer;

/**
 * Lists the keys it received under `received`, so a test sees what the transformer before it returned.
 */
final class CountingFrontMatterTransformer implements FrontMatterTransformer
{
    public function getKeys(): array
    {
        return [];
    }

    public function transform(array $frontMatter): array
    {
        return [...$frontMatter, 'received' => array_keys($frontMatter)];
    }
}
