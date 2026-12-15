<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Page;
use b4CMS\Services\ContentUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A page as plain data for JSON renderers; its Markdown source and storage columns stay out.
 *
 * @mixin Page
 */
class PageResource extends JsonResource
{
    /**
     * The public fields of the page, its dates as ISO 8601 strings; `html` is the trusted, pre-rendered content.
     *
     * @param Request $request
     *
     * @return array{
     *     slug: string,
     *     url: string,
     *     title: string,
     *     description: string,
     *     html: string,
     *     published_at: string,
     *     modified_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        assert($page instanceof Page);

        return [
            'slug' => $page->slug,
            'url' => app(ContentUrlService::class)->getPageUrl($page),
            'title' => $page->title,
            'description' => $page->description,
            'html' => $page->html,
            'published_at' => $page->published_at->toIso8601String(),
            'modified_at' => $page->modified_at?->toIso8601String(),
        ];
    }
}
