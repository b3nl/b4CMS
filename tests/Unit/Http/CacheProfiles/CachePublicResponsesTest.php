<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\CacheProfiles;

use b4CMS\Http\CacheProfiles\CachePublicResponses;
use b4CMS\Tests\TestCase;
use Illuminate\Http\Request;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

final class CachePublicResponsesTest extends TestCase
{
    private function getProfile(): CachePublicResponses
    {
        return app(CachePublicResponses::class);
    }

    private function makeResponse(int $status, string $contentType): Response
    {
        return new Response('body', $status, ['Content-Type' => $contentType]);
    }

    /**
     * Content types the profile stores.
     *
     * @return Iterator<string, array{string}>
     */
    public static function provideCacheableContentTypes(): Iterator
    {
        yield 'html' => ['text/html; charset=UTF-8'];
        yield 'text' => ['text/plain'];
        yield 'xml' => ['application/xml; charset=UTF-8'];
        yield 'atom' => ['application/atom+xml'];
        yield 'rss' => ['application/rss+xml'];
        yield 'json feed' => ['application/feed+json'];
        yield 'json' => ['application/json'];
        yield 'png' => ['image/png'];
    }

    /**
     * Content types the profile leaves out.
     *
     * @return Iterator<string, array{string}>
     */
    public static function provideOtherContentTypes(): Iterator
    {
        yield 'jpeg' => ['image/jpeg'];
        yield 'pdf' => ['application/pdf'];
        yield 'binary' => ['application/octet-stream'];
    }

    public function testCachesAClientError(): void
    {
        foreach ([400, 404, 410] as $status) {
            self::assertTrue($this->getProfile()->shouldCacheResponse($this->makeResponse($status, 'text/html')));
        }
    }

    public function testCachesAGetRequestWithOnlyTrackingParameters(): void
    {
        self::assertTrue($this->getProfile()->shouldCacheRequest(Request::create('/?utm_source=linkedin&fbclid=1')));
    }

    public function testCachesAGetRequestWithoutAQueryString(): void
    {
        self::assertTrue($this->getProfile()->shouldCacheRequest(Request::create('/posts')));
    }

    #[DataProvider('provideCacheableContentTypes')]
    public function testCachesTheCacheableContentTypes(string $contentType): void
    {
        self::assertTrue($this->getProfile()->shouldCacheResponse($this->makeResponse(200, $contentType)));
    }

    public function testDoesNotCacheAGetRequestWithAQueryString(): void
    {
        self::assertFalse($this->getProfile()->shouldCacheRequest(Request::create('/posts?page=2')));
    }

    public function testDoesNotCacheAPostRequest(): void
    {
        self::assertFalse($this->getProfile()->shouldCacheRequest(Request::create('/', 'POST')));
    }

    public function testDoesNotCacheARedirect(): void
    {
        self::assertFalse($this->getProfile()->shouldCacheResponse($this->makeResponse(301, 'text/html')));
    }

    public function testDoesNotCacheARequestWithASession(): void
    {
        $request = Request::create('/posts');
        $request->setLaravelSession(app('session.store'));

        self::assertFalse($this->getProfile()->shouldCacheRequest($request));
    }

    public function testDoesNotCacheAServerError(): void
    {
        self::assertFalse($this->getProfile()->shouldCacheResponse($this->makeResponse(500, 'text/html')));
        self::assertFalse($this->getProfile()->shouldCacheResponse($this->makeResponse(503, 'text/html')));
    }

    public function testDoesNotCacheAnErrorOfAnotherContentType(): void
    {
        self::assertFalse($this->getProfile()->shouldCacheResponse($this->makeResponse(404, 'image/jpeg')));
    }

    #[DataProvider('provideOtherContentTypes')]
    public function testDoesNotCacheOtherContentTypes(string $contentType): void
    {
        self::assertFalse($this->getProfile()->shouldCacheResponse($this->makeResponse(200, $contentType)));
    }
}
