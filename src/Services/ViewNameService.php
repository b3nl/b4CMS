<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Exceptions\{InvalidViewNameException, UnknownViewKeyException};

/**
 * Resolves a b4CMS view key to the name of the view that answers it: the host's override from `b4cms.views`, else
 * the default.
 *
 * The page keys default to the host's own view of the same name; the sitemap and the meta texts default to the
 * package's `b4cms::` views. Every call checks the configured keys, so a misspelt override fails loudly.
 */
final readonly class ViewNameService
{
    private const array DEFAULTS = [
        'archives' => 'archives',
        'home' => 'home',
        'meta.llms' => 'b4cms::meta.llms',
        'meta.robots' => 'b4cms::meta.robots',
        'pages.show' => 'pages.show',
        'posts.index' => 'posts.index',
        'posts.show' => 'posts.show',
        'search' => 'search',
        'sitemap.index' => 'b4cms::sitemap.index',
        'sitemap.pages' => 'b4cms::sitemap.pages',
        'tags.index' => 'tags.index',
        'tags.show' => 'tags.show',
    ];

    /**
     * Returns the name of the view for the key.
     *
     * @param string $key
     *
     * @throws InvalidViewNameException When the override of the key is not a view name.
     * @throws UnknownViewKeyException When the key, or a key of `b4cms.views`, is not one of b4CMS.
     *
     * @return string
     */
    public function getViewName(string $key): string
    {
        $overrides = config()->array('b4cms.views');

        foreach (array_merge([$key], array_keys($overrides)) as $candidate) {
            if (!array_key_exists($candidate, self::DEFAULTS)) {
                throw UnknownViewKeyException::forKey((string) $candidate, array_keys(self::DEFAULTS));
            }
        }

        $override = array_key_exists($key, $overrides) ? $overrides[$key] : self::DEFAULTS[$key];

        return is_string($override) ? $override : throw InvalidViewNameException::forKey($key);
    }
}
