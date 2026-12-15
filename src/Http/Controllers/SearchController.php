<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Http\Requests\SearchRequest;
use b4CMS\Services\PostService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The search over the posts: the form and the posts matching its term.
 */
final class SearchController
{
    public function __invoke(
        SearchRequest $request,
        PageRenderer $renderer,
        PostService $postService,
    ): Response|Responsable {
        $term = $request->getSearchTerm();

        return $renderer->render('search', ['term' => $term, 'posts' => $postService->searchPosts($term)]);
    }
}
