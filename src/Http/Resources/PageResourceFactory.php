<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Page;
use b4CMS\Services\{ContentUrlService, FrontMatterService};
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Builds `PageResource`s with the services they need, so a host can swap them in the container.
 */
class PageResourceFactory
{
    public function __construct(
        private readonly ContentUrlService $contentUrlService,
        private readonly FrontMatterService $frontMatterService,
    ) {
        // just promotions
    }

    /**
     * Returns the resources of the pages, in their order.
     *
     * @param Page[] $pages
     *
     * @phpstan-param iterable<Page> $pages
     *
     * @return AnonymousResourceCollection
     */
    public function collection(iterable $pages): AnonymousResourceCollection
    {
        $resources = [];

        foreach ($pages as $page) {
            $resources[] = $this->make($page);
        }

        return PageResource::collection($resources);
    }

    public function make(Page $page): PageResource
    {
        return app(PageResource::class, [
            'resource' => $page,
            'contentUrlService' => $this->contentUrlService,
            'frontMatterService' => $this->frontMatterService,
        ]);
    }
}
