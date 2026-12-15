<?php

declare(strict_types=1);

namespace b4CMS\Http\CacheProfiles;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\ResponseCache\CacheProfiles\CacheAllSuccessfulGetRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Caches the public GET pages, feeds and images, and their client errors.
 *
 * A request with a query string or a session is left out.
 *
 * A missing page is a 404 for every visitor until an import or `b4cms:publish-scheduled` empties the cache.
 */
class CachePublicResponses extends CacheAllSuccessfulGetRequests
{
    public function shouldCacheRequest(Request $request): bool
    {
        return parent::shouldCacheRequest($request)
            && !$request->hasSession()
            && count($request->except(config()->array('responsecache.ignored_query_parameters'))) === 0;
    }

    // A server error may pass with its cause (a locked database); cached, it would outlive it until the next import.
    public function shouldCacheResponse(Response $response): bool
    {
        return ($response->isSuccessful() || $response->isClientError())
            && Str::contains(
                (string) $response->headers->get('Content-Type'),
                ['text/', '/json', '+json', '/xml', '+xml', 'image/png'],
            );
    }
}
