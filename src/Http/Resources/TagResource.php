<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Tag;
use b4CMS\Services\ContentUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A tag as plain data for JSON renderers.
 *
 * @mixin Tag
 */
class TagResource extends JsonResource
{
    /**
     * The name, slug and URL of the tag; the URL is null if the host registers no tag routes.
     *
     * @param Request $request
     *
     * @return array{name: string, slug: string, url: string|null}
     */
    public function toArray(Request $request): array
    {
        $tag = $this->resource;
        assert($tag instanceof Tag);

        return [
            'name' => $tag->name,
            'slug' => $tag->slug,
            'url' => app(ContentUrlService::class)->getTagUrl($tag),
        ];
    }
}
