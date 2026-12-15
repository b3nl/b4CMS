<?php

declare(strict_types=1);

namespace b4CMS\Http\Middleware;

use b4CMS\Data\ContentDirectory;
use b4CMS\Enums\ContentType;
use b4CMS\Services\ContentFingerprintService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Imports the changed Markdown posts and pages before the request, so an edited file shows on the next reload.
 *
 * Only in the local environment and while `b4cms.auto_import` is on; otherwise the content directories are not even
 * read.
 */
class ImportChangedContent
{
    public function __construct(private readonly ContentFingerprintService $contentFingerprintService)
    {
        // just promotions
    }

    /**
     * Imports the content directories if they changed since the last import, then passes the request on.
     *
     * An invalid file fails the request, as `b4cms:import` would; the next request tries again.
     *
     * @phpstan-param Closure(Request): Response $next
     *
     * @param Request $request
     * @param Closure $next
     *
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isLocal() && config()->boolean('b4cms.auto_import')) {
            $this->contentFingerprintService->importIfChanged(
                app(ContentDirectory::class, [
                    'type' => ContentType::POST,
                    'path' => config()->string('b4cms.posts_path'),
                ]),
                app(ContentDirectory::class, [
                    'type' => ContentType::PAGE,
                    'path' => config()->string('b4cms.pages_path'),
                ]),
            );
        }

        return $next($request);
    }
}
