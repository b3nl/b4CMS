<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Page;
use b4CMS\Services\{ContentUrlService, FrontMatterService};
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A page as plain data for JSON renderers; its Markdown source and storage columns stay out.
 *
 * Built by `PageResourceFactory`, which hands in the services.
 *
 * @mixin Page
 */
class PageResource extends JsonResource
{
    public function __construct(
        Page $resource,
        private readonly ContentUrlService $contentUrlService,
        private readonly FrontMatterService $frontMatterService,
    ) {
        parent::__construct($resource);
    }

    /**
     * The public fields of the page, its dates as ISO 8601 strings; `html` is the trusted, pre-rendered content.
     *
     * An embedded page has no route, so no `url`. `front_matter` is the host's own front matter, as its transformers
     * shape it.
     *
     * @param Request $request
     *
     * @return array{
     *     slug: string,
     *     url: string|null,
     *     title: string,
     *     description: string,
     *     html: string,
     *     published_at: string,
     *     modified_at: string|null,
     *     front_matter: array<array-key, mixed>,
     * }
     */
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        assert($page instanceof Page);

        return [
            'slug' => $page->slug,
            'url' => $page->embedded ? null : $this->contentUrlService->getPageUrl($page),
            'title' => $page->title,
            'description' => $page->description,
            'html' => $page->html,
            'published_at' => $page->published_at->toIso8601String(),
            'modified_at' => $page->modified_at?->toIso8601String(),
            'front_matter' => $this->frontMatterService->getFrontMatter($page),
        ];
    }
}
