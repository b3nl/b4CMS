<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\{ContentDirectory, ContentDocument, ContentImportResult, ImportResult};
use b4CMS\Enums\ContentType;
use b4CMS\Events\ContentImported;
use b4CMS\Exceptions\{ContentDirectoryNotFoundException, InvalidContentException};
use b4CMS\Models\{Page, Post};
use b4CMS\Repositories\{PageRepository, PostRepository, TagRepository};
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use League\CommonMark\Exception\CommonMarkException;
use Throwable;

/**
 * Synchronizes the Markdown posts and pages of the content directories into the database.
 *
 * The files are the source of truth: a post or page is created or updated from its file, and one of an imported
 * type whose file is gone is deleted, as is a tag no post is filed under any more. The files are validated before
 * the database is touched; the changes run in one transaction. The HTML is rendered in it once every post and page is
 * saved, so a code block component (`b4cms.code_blocks`) can read the posts and pages of the import.
 */
class ContentImportService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly ContentDocumentPersister $contentDocumentPersister,
        private readonly ContentFileFinder $contentFileFinder,
        private readonly ContentFileParser $contentFileParser,
        private readonly Dispatcher $events,
        private readonly MarkdownRenderer $markdownRenderer,
        private readonly PageRepository $pageRepository,
        private readonly PostRepository $postRepository,
        private readonly ReservedSlugService $reservedSlugService,
        private readonly TagRepository $tagRepository,
    ) {
        // just promotions
    }

    /**
     * Throws if a page expands to a page that is not served: none of the import, a post, a draft or an embedded page.
     *
     * @param ContentDocument[] $documents
     * @phpstan-param array<string, ContentDocument> $documents
     * @throws InvalidContentException If an expanded page is not served.
     *
     * @return void
     */
    private function assertExpandedPagesAreServed(array $documents): void
    {
        foreach ($documents as $document) {
            if ($document->expandedPage === null) {
                continue;
            }

            $expandedPage = $documents[$document->expandedPage] ?? null;

            if (
                $expandedPage?->type !== ContentType::PAGE
                || $expandedPage->draft
                || $expandedPage->embedded
            ) {
                throw InvalidContentException::forUnknownExpandedPage(
                    $document->expandedPage,
                    $document->type->getQualifiedFileName($document->sourceFile),
                );
            }
        }
    }

    /**
     * Throws if a slug, or the first folder of a nested one, is taken by a fixed route.
     *
     * @param ContentDocument[] $documents
     * @throws InvalidContentException If a slug is reserved.
     *
     * @return void
     */
    private function assertSlugsAreFree(array $documents): void
    {
        foreach ($documents as $document) {
            if ($this->reservedSlugService->isReserved($document->slug, $document->type)) {
                throw InvalidContentException::forReservedSlug(
                    $document->slug,
                    $document->type->getQualifiedFileName($document->sourceFile),
                );
            }
        }
    }

    /**
     * Deletes the content of a type whose slug is not given and returns how many were deleted.
     *
     * @param ContentType $type
     * @param string[] $slugs
     *
     * @return int
     */
    private function deleteAllExcept(ContentType $type, array $slugs): int
    {
        return match ($type) {
            ContentType::PAGE => $this->pageRepository->deleteAllExcept($slugs),
            ContentType::POST => $this->postRepository->deleteAllExcept($slugs),
        };
    }

    /**
     * Returns the documents of a type, keyed by their slugs.
     *
     * @phpstan-param array<string, ContentDocument> $documents
     *
     * @param ContentType $type
     * @param ContentDocument[] $documents
     *
     * @return array<string, ContentDocument>
     */
    private function getDocumentsOf(ContentType $type, array $documents): array
    {
        return array_filter($documents, static fn (ContentDocument $document): bool => $document->type === $type);
    }

    /**
     * Imports the `*.md` files of the directories; only the types of the given directories are synchronized.
     *
     * A type without a directory keeps its content. Pages are read from the sub-folders too (`help/blog.md` is
     * `/help/blog`), posts from the top level only. Every import dispatches `ContentImported`, also when nothing
     * changed and when it fails, so a host can empty its caches: a deploy imports after the build replaced the assets.
     *
     * @throws CommonMarkException If a body cannot be rendered.
     * @throws ContentDirectoryNotFoundException If a directory does not exist.
     * @throws InvalidContentException If a file is invalid, two files share a slug, a slug is reserved or a page
     *     expands to a page that is not served.
     * @throws Throwable If the transaction fails.
     *
     * @return ContentImportResult
     */
    public function import(ContentDirectory ...$directories): ContentImportResult
    {
        try {
            $types = [];
            $documents = [];

            foreach ($directories as $directory) {
                $types[$directory->type->value] = $directory->type;
                $documents = $this->parseDirectory($directory, $documents);
            }

            $this->assertSlugsAreFree($documents);
            $this->assertExpandedPagesAreServed($documents);

            return $this->connection->transaction(
                fn (): ContentImportResult => $this->persist($types, $documents),
            );
        } finally {
            $this->events->dispatch(app(ContentImported::class));
        }
    }

    /**
     * Parses the files of a directory and adds them to the documents parsed so far, keyed by their slugs.
     *
     * @phpstan-param array<string, ContentDocument> $documents
     *
     * @param ContentDirectory $directory
     * @param ContentDocument[] $documents
     *
     * @throws ContentDirectoryNotFoundException If the directory does not exist.
     * @throws InvalidContentException If a file is invalid or shares its slug with another file, of either type.
     *
     * @return array<string, ContentDocument>
     */
    private function parseDirectory(ContentDirectory $directory, array $documents): array
    {
        $type = $directory->type;

        foreach ($this->contentFileFinder->getFiles($directory) as $file) {
            $document = $this->contentFileParser->parse(
                $type,
                $file->getRelativePathname(),
                $file->getContents(),
                config()->string('b4cms.author'),
            );

            if (array_key_exists($document->slug, $documents)) {
                $other = $documents[$document->slug];

                throw InvalidContentException::forDuplicateSlug(
                    $document->slug,
                    $type->getQualifiedFileName($document->sourceFile),
                    $other->type->getQualifiedFileName($other->sourceFile),
                );
            }

            $documents[$document->slug] = $document;
        }

        return $documents;
    }

    /**
     * Writes the documents into the database and deletes the gone content of the imported types and the unused tags.
     *
     * The deletions come first: a file moved from one directory to the other keeps its slug, which the unique index
     * only releases once the old row is deleted. The HTML comes last, see `persistHtml()`.
     *
     * @phpstan-param array<string, ContentDocument> $documents
     * @throws CommonMarkException If a body cannot be rendered.
     *
     * @param ContentType[] $types The imported types, keyed by their values.
     * @param ContentDocument[] $documents
     *
     * @return ContentImportResult
     */
    private function persist(array $types, array $documents): ContentImportResult
    {
        $deleted = [];

        foreach ($types as $value => $type) {
            $deleted[$value] = $this->deleteAllExcept($type, array_keys($this->getDocumentsOf($type, $documents)));
        }

        $statuses = $this->persistHtml(
            $documents,
            array_map($this->contentDocumentPersister->persist(...), $documents),
        );
        $results = [];

        foreach ($types as $value => $type) {
            $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

            foreach (array_keys($this->getDocumentsOf($type, $documents)) as $slug) {
                $counts[$statuses[$slug]]++;
            }

            $results[$value] = app(ImportResult::class, [...$counts, 'deleted' => $deleted[$value]]);
        }

        $this->tagRepository->deleteUnused();

        return app(ContentImportResult::class, ['results' => $results]);
    }

    /**
     * Renders and stores the HTML of the saved documents and returns their statuses.
     *
     * A document whose data was unchanged counts as updated when its HTML changed. It runs once every document is
     * saved: a code block component may read the other posts and pages, a list of pages the title and description of
     * each.
     *
     * @throws CommonMarkException If a body cannot be rendered.
     *
     * @param ContentDocument[] $documents
     * @param string[] $statuses The statuses of saving their data, keyed by their slugs.
     *
     * @phpstan-param array<string, ContentDocument> $documents
     * @phpstan-param array<string, 'created'|'unchanged'|'updated'> $statuses
     *
     * @return array<string, 'created'|'unchanged'|'updated'>
     */
    private function persistHtml(array $documents, array $statuses): array
    {
        foreach ($documents as $slug => $document) {
            $html = $this->markdownRenderer->render($document->body, $document->tableOfContents);
            $isChanged = $this->contentDocumentPersister->persistHtml($document, $html);
            $statuses[$slug] = $isChanged && $statuses[$slug] === 'unchanged' ? 'updated' : $statuses[$slug];
        }

        return $statuses;
    }
}
