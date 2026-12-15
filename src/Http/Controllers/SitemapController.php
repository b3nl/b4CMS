<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Services\{PageService, PostService, TagService, ViewNameService};
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;

/**
 * The XML sitemap, split like the former Astro sitemap into an index and one sitemap of pages.
 *
 * The views render directly, not through the `PageRenderer`: the answer is XML for every host.
 */
final readonly class SitemapController
{
    public function __construct(private ResponseFactory $responseFactory, private ViewNameService $viewNameService)
    {
        // just promotions
    }

    /**
     * Returns the sitemap index.
     *
     * @return Response
     */
    public function index(): Response
    {
        return $this->respond($this->viewNameService->getViewName('sitemap.index'), []);
    }

    public function pages(PageService $pageService, PostService $postService, TagService $tagService): Response
    {
        $tags = $tagService->getUsedTags();

        return $this->respond($this->viewNameService->getViewName('sitemap.pages'), [
            'pages' => $pageService->getPublishedPages(),
            'posts' => $postService->getPublishedPosts(),
            'lastPostsPage' => $postService->getLastPostsPage(),
            'tags' => $tags,
            'lastPagesOfTags' => $postService->getLastPagesOfTags($tags),
        ]);
    }

    /**
     * Renders the view as the XML answer.
     *
     * @param string $view
     * @param mixed[] $data
     *
     * @return Response
     */
    private function respond(string $view, array $data): Response
    {
        return $this->responseFactory
            ->view($view, $data)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
