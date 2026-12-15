<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Models\Post;
use b4CMS\Services\{PageService, PostService};
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * Posts and pages under one route: a listed post wins, otherwise a listed page, else 404.
 *
 * A slug is unique across posts and pages, so at most one of them answers.
 */
final class ContentController
{
    public function __invoke(
        PageRenderer $renderer,
        PostService $postService,
        PageService $pageService,
        string $slug,
    ): Response|Responsable {
        $post = $postService->findPublishedPost($slug);

        return $post instanceof Post
            ? $renderer->render('posts.show', $postService->getPostPageData($post))
            : $renderer->render('pages.show', ['page' => $pageService->getPublishedPage($slug)]);
    }
}
