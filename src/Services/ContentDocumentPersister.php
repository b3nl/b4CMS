<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Models\{Page, Post};
use b4CMS\Repositories\{PageRepository, PostRepository, TagRepository};

/**
 * Writes one parsed post or page with its rendered HTML into the database.
 */
class ContentDocumentPersister
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly PostRepository $postRepository,
        private readonly ReadingTimeService $readingTimeService,
        private readonly TagRepository $tagRepository,
    ) {
        // just promotions
    }

    /**
     * Creates or updates the post or page of a document and says which of the two it did, or that nothing changed.
     *
     * @param ContentDocument $document
     * @param string $html
     *
     * @return 'created'|'unchanged'|'updated'
     */
    public function persist(ContentDocument $document, string $html): string
    {
        return match ($document->type) {
            ContentType::PAGE => $this->persistPage($document, $html),
            ContentType::POST => $this->persistPost($document, $html),
        };
    }

    /**
     * Creates or updates the page of a document.
     *
     * @param ContentDocument $document
     * @param string $html
     *
     * @return 'created'|'unchanged'|'updated'
     */
    private function persistPage(ContentDocument $document, string $html): string
    {
        $page = $this->pageRepository->findBySlug($document->slug) ?? app(Page::class);
        $isNew = !$page->exists;

        $page->fill([
            'slug' => $document->slug,
            'title' => $document->title,
            'description' => $document->description,
            'author' => $document->author,
            'body' => $document->body,
            'html' => $html,
            'draft' => $document->draft,
            'published_at' => $document->publishedAt,
            'modified_at' => $document->modifiedAt,
            'source_file' => $document->sourceFile,
        ]);
        $isChanged = $page->isDirty();
        $page->save();

        return match (true) {
            $isNew => 'created',
            $isChanged => 'updated',
            default => 'unchanged',
        };
    }

    /**
     * Creates or updates the post of a document and files it under its tags.
     *
     * @param ContentDocument $document
     * @param string $html
     *
     * @return 'created'|'unchanged'|'updated'
     */
    private function persistPost(ContentDocument $document, string $html): string
    {
        $post = $this->postRepository->findBySlug($document->slug) ?? app(Post::class);
        $isNew = !$post->exists;

        $post->fill([
            'slug' => $document->slug,
            'title' => $document->title,
            'description' => $document->description,
            'author' => $document->author,
            'body' => $document->body,
            'html' => $html,
            'featured' => $document->featured,
            'draft' => $document->draft,
            'published_at' => $document->publishedAt,
            'modified_at' => $document->modifiedAt,
            'reading_minutes' => $this->readingTimeService->getMinutes($html),
            'og_image' => $document->ogImage,
            'canonical_url' => $document->canonicalUrl,
            'source_file' => $document->sourceFile,
        ]);
        $isChanged = $post->isDirty();
        $post->save();

        $tagChanges = $post->tags()->sync($this->tagRepository->getIdsCreatingMissing($document->tags));
        $isChanged = $isChanged || count($tagChanges['attached']) > 0 || count($tagChanges['detached']) > 0;

        return match (true) {
            $isNew => 'created',
            $isChanged => 'updated',
            default => 'unchanged',
        };
    }
}
