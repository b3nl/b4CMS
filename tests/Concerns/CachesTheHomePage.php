<?php

declare(strict_types=1);

namespace b4CMS\Tests\Concerns;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Spatie\ResponseCache\Facades\ResponseCache;
use Spatie\ResponseCache\Middlewares\CacheResponse;

/**
 * Serves a home page through the response cache, without a session as the host's cached routes have none.
 */
trait CachesTheHomePage
{
    protected function cacheTheHomePage(): void
    {
        $this->get('/')->assertOk()->assertSee('home');
        self::assertTrue($this->isTheHomePageCached());
    }

    protected function isTheHomePageCached(): bool
    {
        return ResponseCache::hasBeenCached(Request::create(url('/')));
    }

    protected function registerTheCachedHomePage(): void
    {
        app(Router::class)->middleware(CacheResponse::class)->get('/', static fn (): string => 'home');
    }
}
