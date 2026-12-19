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
     * The link to the page that tells the full story, if the page names one that still exists, with its label.
     *
     * @param Page $page
     * @param ContentUrlService $contentUrlService
     *
     * @return array{url: string, label: string}|null
     */
    private function getExpandedPage(Page $page, ContentUrlService $contentUrlService): ?array
    {
        $label = $page->expanded_page_label;
        // Only touches the relation when the page names one: a host that prevents lazy loading would throw otherwise.
        $expandedPage = $page->expanded_page === null ? null : $page->expandedPage;

        return $label === null || $expandedPage === null
            ? null
            : ['url' => $contentUrlService->getPageUrl($expandedPage), 'label' => $label];
    }

    /**
     * The public fields of the page, its dates as ISO 8601 strings; `html` is the trusted, pre-rendered content.
     *
     * An embedded page has no route, so no `url`. `expanded_page` links the page that tells the full story, if any.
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
     *     expanded_page: array{url: string, label: string}|null,
     * }
     */
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        assert($page instanceof Page);
        $contentUrlService = app(ContentUrlService::class);

        return [
            'slug' => $page->slug,
            'url' => $page->embedded ? null : $contentUrlService->getPageUrl($page),
            'title' => $page->title,
            'description' => $page->description,
            'html' => $page->html,
            'published_at' => $page->published_at->toIso8601String(),
            'modified_at' => $page->modified_at?->toIso8601String(),
            'expanded_page' => $this->getExpandedPage($page, $contentUrlService),
        ];
    }
}
