<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\PageService;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * A listed page, on a route that serves pages only.
 */
final class PageController
{
    public function __invoke(PageRenderer $renderer, PageService $pageService, string $slug): Response|Responsable
    {
        return $renderer->render('pages.show', ['page' => $pageService->getPublishedPage($slug)]);
    }
}
