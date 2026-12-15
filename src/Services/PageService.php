<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Models\Page;
use b4CMS\Repositories\PageRepository;
use Illuminate\Database\Eloquent\{Collection, ModelNotFoundException};

class PageService
{
    public function __construct(
        private readonly PageRepository $pageRepository,
    ) {
        // just promotions
    }

    /**
     * Returns a listed page.
     *
     * @param string $slug
     * @throws ModelNotFoundException If no listed page has the slug.
     *
     * @return Page
     */
    public function getPublishedPage(string $slug): Page
    {
        return $this->pageRepository->findPublishedBySlug($slug)
            ?? throw (new ModelNotFoundException())->setModel(Page::class, [$slug]);
    }

    /**
     * Returns every listed page, ordered by slug.
     *
     * @return Collection<int, Page>
     */
    public function getPublishedPages(): Collection
    {
        return $this->pageRepository->getPublished();
    }
}
