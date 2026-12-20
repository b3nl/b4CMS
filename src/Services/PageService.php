<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\EmbeddedPageQuery;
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
     * Returns the published embedded pages of the query's folder and its sub-folders, ordered by their file names.
     *
     * An embedded page has no route of its own: the host shows it inside one of its pages, e.g. as a section.
     *
     * @param EmbeddedPageQuery $query
     *
     * @return Collection<int, Page>
     */
    public function getEmbeddedPages(EmbeddedPageQuery $query): Collection
    {
        return $this->pageRepository->getPublishedEmbedded($query->folder);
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
