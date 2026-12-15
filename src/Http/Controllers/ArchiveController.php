<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\PostService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The archives page: every listed post by year and month.
 */
final class ArchiveController
{
    public function __invoke(PageRenderer $renderer, PostService $postService): Response|Responsable
    {
        return $renderer->render('archives', ['archive' => $postService->getArchive()]);
    }
}
