<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FrontMatterTransformer;

/**
 * Shapes only front matter with a `series` or a `part`: it marks that it ran.
 */
final class SeriesFrontMatterTransformer implements FrontMatterTransformer
{
    public function getKeys(): array
    {
        return ['series', 'part'];
    }

    public function transform(array $frontMatter): array
    {
        return [...$frontMatter, 'shapedAsSeries' => true];
    }
}
