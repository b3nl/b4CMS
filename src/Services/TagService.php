<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Models\Tag;
use b4CMS\Repositories\TagRepository;
use Illuminate\Database\Eloquent\{Collection, ModelNotFoundException};

/**
 * Reads the tags the listed posts are filed under.
 */
class TagService
{
    /**
     * Creates the service.
     *
     * @param TagRepository $tagRepository
     */
    public function __construct(private readonly TagRepository $tagRepository)
    {
        // just promotions
    }

    /**
     * Returns a tag a listed post is filed under.
     *
     * @param string $slug
     * @throws ModelNotFoundException If no listed post is filed under the tag.
     *
     * @return Tag
     */
    public function getUsedTag(string $slug): Tag
    {
        return $this->tagRepository->findUsedBySlug($slug)
            ?? throw (new ModelNotFoundException())->setModel(Tag::class, [$slug]);
    }

    /**
     * Returns the tags the listed posts are filed under, ordered by slug.
     *
     * @return Collection<int, Tag>
     */
    public function getUsedTags(): Collection
    {
        return $this->tagRepository->getUsed();
    }
}
