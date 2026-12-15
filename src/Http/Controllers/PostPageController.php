<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\PostService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page of a listed post, on a route that serves posts only.
 */
final class PostPageController
{
    public function __invoke(PageRenderer $renderer, PostService $postService, string $slug): Response|Responsable
    {
        return $renderer->render(
            'posts.show',
            $postService->getPostPageData($postService->getPublishedPost($slug)),
        );
    }
}
