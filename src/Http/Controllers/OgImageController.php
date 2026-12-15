<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Services\{OgImageService, PostService};
use Illuminate\Http\Response;

/**
 * The Open Graph images of the site and of the posts, answered as PNGs rather than through the page renderer.
 */
final class OgImageController
{
    /**
     * How long a client or CDN may cache an image, in seconds.
     */
    public const int MAX_AGE = 86400;

    private function getPngResponse(string $png): Response
    {
        return response($png)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'public, max-age=' . self::MAX_AGE);
    }

    /**
     * Returns the image of a post, found by its kebab-cased title like on the former Astro blog.
     *
     * @param PostService $postService
     * @param OgImageService $ogImageService
     * @param string $titleSlug
     *
     * @return Response
     */
    public function post(PostService $postService, OgImageService $ogImageService, string $titleSlug): Response
    {
        return $this->getPngResponse(
            $ogImageService->renderPostImage($postService->getPublishedPostByTitleSlug($titleSlug)),
        );
    }

    public function site(OgImageService $ogImageService): Response
    {
        return $this->getPngResponse($ogImageService->renderSiteImage());
    }
}
