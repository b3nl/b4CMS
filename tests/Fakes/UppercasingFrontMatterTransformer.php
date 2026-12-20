<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FrontMatterTransformer;

/**
 * Upper-cases the front matter's string values and marks that it ran.
 */
final class UppercasingFrontMatterTransformer implements FrontMatterTransformer
{
    public function getKeys(): array
    {
        return [];
    }

    public function transform(array $frontMatter): array
    {
        foreach ($frontMatter as $key => $value) {
            if (is_string($value)) {
                $frontMatter[$key] = strtoupper($value);
            }
        }

        return [...$frontMatter, 'uppercased' => true];
    }
}
