<?php

declare(strict_types=1);

namespace b4CMS\Http\Resources;

use b4CMS\Models\Post;
use b4CMS\Services\ContentUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A post as plain data for JSON renderers; its Markdown source and storage columns stay out.
 *
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * The public fields of the post, its dates as ISO 8601 strings; `html` is the trusted, pre-rendered content.
     *
     * `og_image` is the resolved image URL: the one the front matter names, else the generated one (null if none).
     *
     * @param Request $request
     *
     * @return array{
     *     id: int,
     *     slug: string,
     *     url: string,
     *     title: string,
     *     description: string,
     *     html: string,
     *     author: string,
     *     published_at: string,
     *     modified_at: string|null,
     *     reading_minutes: int,
     *     featured: bool,
     *     og_image: string|null,
     *     tags: array<mixed>,
     * }
     */
    public function toArray(Request $request): array
    {
        $post = $this->resource;
        assert($post instanceof Post);
        $urls = app(ContentUrlService::class);

        return [
            'id' => $post->id,
            'slug' => $post->slug,
            'url' => $urls->getPostUrl($post),
            'title' => $post->title,
            'description' => $post->description,
            'html' => $post->html,
            'author' => $post->author,
            'published_at' => $post->published_at->toIso8601String(),
            'modified_at' => $post->modified_at?->toIso8601String(),
            'reading_minutes' => $post->reading_minutes,
            'featured' => $post->featured,
            'og_image' => $urls->getPostOgImageUrl($post),
            'tags' => TagResource::collection($post->tags)->resolve(),
        ];
    }
}
