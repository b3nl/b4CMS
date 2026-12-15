<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\PostService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The home page: the featured and the recent posts.
 */
final class HomeController
{
    public function __invoke(PageRenderer $renderer, PostService $postService): Response|Responsable
    {
        return $renderer->render('home', [
            'featuredPosts' => $postService->getFeaturedPosts(),
            'recentPosts' => $postService->getRecentPosts(),
        ]);
    }
}
