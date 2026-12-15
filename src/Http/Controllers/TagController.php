<?php

declare(strict_types=1);

namespace b4CMS\Http\Controllers;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Services\{PostService, TagService};
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The list of tags and the posts filed under a tag.
 */
final class TagController
{
    /**
     * Shows every tag a listed post is filed under.
     *
     * @param PageRenderer $renderer
     * @param TagService $tagService
     *
     * @return Response|Responsable
     */
    public function index(PageRenderer $renderer, TagService $tagService): Response|Responsable
    {
        return $renderer->render('tags.index', ['tags' => $tagService->getUsedTags()]);
    }

    /**
     * Shows a page of the posts filed under a tag, newest first.
     *
     * @param PageRenderer $renderer
     * @param TagService $tagService
     * @param PostService $postService
     * @param string $tag
     * @param int $page
     *
     * @return Response|Responsable
     */
    public function show(
        PageRenderer $renderer,
        TagService $tagService,
        PostService $postService,
        string $tag,
        int $page = 1,
    ): Response|Responsable {
        $usedTag = $tagService->getUsedTag($tag);

        return $renderer->render(
            'tags.show',
            ['tag' => $usedTag, 'posts' => $postService->getPostsPageForTag($usedTag, $page)],
        );
    }
}
