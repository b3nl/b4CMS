<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Post;
use b4CMS\Services\{ContentUrlService, FrontMatterService};
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Builds `PostResource`s with the services they need, so a host can swap them in the container.
 */
class PostResourceFactory
{
    public function __construct(
        private readonly ContentUrlService $contentUrlService,
        private readonly FrontMatterService $frontMatterService,
        private readonly TagResourceFactory $tagResourceFactory,
    ) {
        // just promotions
    }

    /**
     * Returns the resources of the posts, in their order.
     *
     * @param Post[] $posts
     *
     * @phpstan-param iterable<Post> $posts
     *
     * @return AnonymousResourceCollection
     */
    public function collection(iterable $posts): AnonymousResourceCollection
    {
        $resources = [];

        foreach ($posts as $post) {
            $resources[] = $this->make($post);
        }

        return PostResource::collection($resources);
    }

    public function make(Post $post): PostResource
    {
        return app(PostResource::class, [
            'resource' => $post,
            'contentUrlService' => $this->contentUrlService,
            'frontMatterService' => $this->frontMatterService,
            'tagResourceFactory' => $this->tagResourceFactory,
        ]);
    }
}
