<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Tag;
use b4CMS\Services\ContentUrlService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Builds `TagResource`s with the URL service they need, so a host can swap it in the container.
 */
class TagResourceFactory
{
    public function __construct(private readonly ContentUrlService $contentUrlService)
    {
        // just promotions
    }

    /**
     * Returns the resources of the tags, in their order.
     *
     * @param Tag[] $tags
     *
     * @phpstan-param iterable<Tag> $tags
     *
     * @return AnonymousResourceCollection
     */
    public function collection(iterable $tags): AnonymousResourceCollection
    {
        $resources = [];

        foreach ($tags as $tag) {
            $resources[] = $this->make($tag);
        }

        return TagResource::collection($resources);
    }

    public function make(Tag $tag): TagResource
    {
        return app(TagResource::class, ['resource' => $tag, 'contentUrlService' => $this->contentUrlService]);
    }
}
