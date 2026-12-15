<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\PostService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The list of every listed post, a page at a time.
 */
final class PostController
{
    public function __invoke(PageRenderer $renderer, PostService $postService, int $page = 1): Response|Responsable
    {
        return $renderer->render('posts.index', ['posts' => $postService->getPostsPage($page)]);
    }
}
