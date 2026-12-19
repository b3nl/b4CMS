<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\ContentDocument;
use b4CMS\Enums\ContentType;
use b4CMS\Models\{Page, Post};
use b4CMS\Repositories\{PageRepository, PostRepository, TagRepository};

/**
 * Writes one parsed post or page into the database: first its data, then its rendered HTML.
 *
 * The HTML comes second, so the code block components that render it can read every post and page of the import.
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
     * Returns the stored post or page of a document, a new one if none is stored.
     *
     * @param ContentDocument $document
     *
     * @return Page|Post
     */
    private function findOrMake(ContentDocument $document): Page|Post
    {
        return match ($document->type) {
            ContentType::PAGE => $this->pageRepository->findBySlug($document->slug) ?? app(Page::class),
            ContentType::POST => $this->postRepository->findBySlug($document->slug) ?? app(Post::class),
        };
    }

    /**
     * Creates or updates the post or page of a document without its HTML and says what it did.
     *
     * `created`, `updated` or, when nothing changed, `unchanged`. A new one has an empty HTML until `persistHtml()`
     * stores it.
     *
     * @param ContentDocument $document
     *
     * @return 'created'|'unchanged'|'updated'
     */
    public function persist(ContentDocument $document): string
    {
        $content = $this->findOrMake($document);

        return match (true) {
            $content instanceof Page => $this->persistPage($content, $document),
            $content instanceof Post => $this->persistPost($content, $document),
        };
    }

    /**
     * Stores the rendered HTML of a document's post or page and says whether it changed.
     *
     * The post or page is the one `persist()` saved; a post gets the reading time of the HTML too.
     *
     * @param ContentDocument $document
     * @param string $html
     *
     * @return bool
     */
    public function persistHtml(ContentDocument $document, string $html): bool
    {
        $content = $this->findOrMake($document);
        $content->html = $html;

        if ($content instanceof Post) {
            $content->reading_minutes = $this->readingTimeService->getMinutes($html);
        }

        $isChanged = $content->isDirty();
        $content->save();

        return $isChanged;
    }

    /**
     * Creates or updates the page of a document.
     *
     * @param Page $page
     * @param ContentDocument $document
     *
     * @return 'created'|'unchanged'|'updated'
     */
    private function persistPage(Page $page, ContentDocument $document): string
    {
        $isNew = !$page->exists;

        $page->fill([
            'slug' => $document->slug,
            'title' => $document->title,
            'description' => $document->description,
            'author' => $document->author,
            'body' => $document->body,
            'html' => $isNew ? '' : $page->html,
            'draft' => $document->draft,
            'published_at' => $document->publishedAt,
            'modified_at' => $document->modifiedAt,
            'source_file' => $document->sourceFile,
            'embedded' => $document->embedded,
            'expanded_page' => $document->expandedPage,
            'expanded_page_label' => $document->expandedPageLabel,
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
     * @param Post $post
     * @param ContentDocument $document
     *
     * @return 'created'|'unchanged'|'updated'
     */
    private function persistPost(Post $post, ContentDocument $document): string
    {
        $isNew = !$post->exists;

        $post->fill([
            'slug' => $document->slug,
            'title' => $document->title,
            'description' => $document->description,
            'author' => $document->author,
            'body' => $document->body,
            'html' => $isNew ? '' : $post->html,
            'featured' => $document->featured,
            'draft' => $document->draft,
            'published_at' => $document->publishedAt,
            'modified_at' => $document->modifiedAt,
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
