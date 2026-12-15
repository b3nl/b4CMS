<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Services\ViewNameService;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;

/**
 * The plain-text files for crawlers and language models: robots.txt and llms.txt.
 *
 * The views render directly, not through the `PageRenderer`: the answer is text for every host.
 */
final readonly class MetaController
{
    public function __construct(private ResponseFactory $responseFactory, private ViewNameService $viewNameService)
    {
        // just promotions
    }

    /**
     * Returns the llms.txt, the guide for language models and agents.
     *
     * @return Response
     */
    public function llms(): Response
    {
        return $this->respond('meta.llms');
    }

    private function respond(string $key): Response
    {
        return $this->responseFactory
            ->view($this->viewNameService->getViewName($key))
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Returns the robots.txt.
     *
     * @return Response
     */
    public function robots(): Response
    {
        return $this->respond('meta.robots');
    }
}
