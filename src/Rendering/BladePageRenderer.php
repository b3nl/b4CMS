<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\ViewNameService;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;

/**
 * Renders a page as the Blade view that `b4cms.views` (or its default) names for the page key.
 */
final readonly class BladePageRenderer implements PageRenderer
{
    public function __construct(private ResponseFactory $responseFactory, private ViewNameService $viewNameService)
    {
        // just promotions
    }

    public function render(string $page, array $data): Response
    {
        return $this->responseFactory->view($this->viewNameService->getViewName($page), $data);
    }
}
