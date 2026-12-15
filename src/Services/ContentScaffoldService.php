<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\ContentDraft;
use b4CMS\Exceptions\ContentScaffoldException;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/**
 * Writes the scaffold of a new post or page: a draft whose file name is its URL.
 *
 * A post is named `{date}-{ascii title}.md`, a page `{ascii folders}/{ascii title}.md`. The draft never publishes,
 * so a forgotten scaffold cannot go live; its description is a placeholder because the import requires one.
 */
class ContentScaffoldService
{
    public const string DESCRIPTION_PLACEHOLDER = 'TODO';

    /**
     * The note after the path of the new draft, with the URL it shows at once published.
     */
    public const string DRAFT_NOTICE = 'It is a draft, and drafts are never shown, not even locally: '
        . 'remove "draft: true" to show it at %s';

    /**
     * The YAML indentation of the front matter, as in the posts of the former Astro blog.
     */
    private const int YAML_INDENTATION = 2;

    /**
     * The YAML nesting level from which the front matter is written inline: none, the tags are a block list.
     */
    private const int YAML_INLINE_LEVEL = PHP_INT_MAX;

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly SlugService $slugService,
    ) {
        // just promotions
    }

    /**
     * Writes the draft of a new page into a directory; an existing file is never overwritten.
     *
     * Folders lead the title, separated by slashes: "help/Über den Blog" writes `help/uber-den-blog.md` (served at
     * `/help/uber-den-blog`) with the title "Über den Blog", creating the folder. Every folder and the file are named
     * after their ASCII slug, which keeps every dot out of the path, so the draft cannot leave the directory.
     *
     * @throws ContentScaffoldException If a folder or the title leaves no name or the file already exists.
     *
     * @param string $directory
     * @param string $title
     * @param CarbonImmutable $publishedAt
     *
     * @return ContentDraft
     */
    public function createPage(string $directory, string $title, CarbonImmutable $publishedAt): ContentDraft
    {
        $folders = explode('/', $title);
        $title = trim(array_pop($folders));
        $name = implode('/', [...array_map($this->getFolderName(...), $folders), $this->getFileName($title)]);

        return $this->writeDraft(
            $directory,
            $name,
            $this->getFrontMatter($title, $this->getPublishedAt($publishedAt)),
        );
    }

    /**
     * Writes the draft of a new post into a directory; an existing file is never overwritten.
     *
     * The file is named after the publication date in the blog's time zone and the ASCII slug of the title, which
     * keeps every path separator and dot of the title out of the file name.
     *
     * @throws ContentScaffoldException If the title leaves no file name or the file already exists.
     *
     * @param string $directory
     * @param string $title
     * @param string[] $tags The tag names; without tags the post is filed under the default tag.
     * @param CarbonImmutable $publishedAt
     *
     * @return ContentDraft
     */
    public function createPost(
        string $directory,
        string $title,
        array $tags,
        CarbonImmutable $publishedAt,
    ): ContentDraft {
        $name = $this->getFileName($title);
        $publishedAt = $this->getPublishedAt($publishedAt);
        $frontMatter = $this->getFrontMatter($title, $publishedAt);

        if (count($tags) > 0) {
            $frontMatter['tags'] = array_values($tags);
        }

        return $this->writeDraft($directory, "{$publishedAt->format('Y-m-d')}-{$name}", $frontMatter);
    }

    /**
     * Returns the ASCII slug of a title, the name of a file.
     *
     * @param string $title
     * @throws ContentScaffoldException If the title leaves no file name.
     *
     * @return string
     */
    private function getFileName(string $title): string
    {
        $name = $this->slugService->getAsciiSlug($title);

        if ($name === '') {
            throw ContentScaffoldException::forTitleWithoutSlug($title);
        }

        return $name;
    }

    /**
     * Returns the ASCII slug of a folder of a page title, the name of a folder.
     *
     * @param string $folder
     * @throws ContentScaffoldException If the folder leaves no name (an empty folder, `.` or `..`).
     *
     * @return string
     */
    private function getFolderName(string $folder): string
    {
        $name = $this->slugService->getAsciiSlug($folder);

        if ($name === '') {
            throw ContentScaffoldException::forFolderWithoutSlug($folder);
        }

        return $name;
    }

    /**
     * Returns the front matter of a new draft.
     *
     * @param string $title
     * @param CarbonImmutable $publishedAt
     *
     * @return mixed[]
     */
    private function getFrontMatter(string $title, CarbonImmutable $publishedAt): array
    {
        return [
            'title' => $title,
            'description' => self::DESCRIPTION_PLACEHOLDER,
            'pubDatetime' => $publishedAt,
            'draft' => true,
        ];
    }

    private function getPublishedAt(CarbonImmutable $publishedAt): CarbonImmutable
    {
        return $publishedAt->setTimezone(config()->string('b4cms.timezone'))->startOfSecond();
    }

    /**
     * Writes a front matter into a new `{name}.md` file of a directory, creating its folders.
     *
     * An existing file is never overwritten.
     *
     * @throws ContentScaffoldException If the file already exists.
     *
     * @param string $directory
     * @param string $name The path of the file relative to the directory, without the extension.
     * @param mixed[] $frontMatter
     *
     * @return ContentDraft
     */
    private function writeDraft(string $directory, string $name, array $frontMatter): ContentDraft
    {
        $path = rtrim($directory, '/') . "/{$name}.md";

        if ($this->filesystem->exists($path)) {
            throw ContentScaffoldException::forExistingFile($path);
        }

        $this->filesystem->ensureDirectoryExists(dirname($path));
        $this->filesystem->put(
            $path,
            "---\n" . Yaml::dump($frontMatter, self::YAML_INLINE_LEVEL, self::YAML_INDENTATION) . "---\n",
        );

        return app(ContentDraft::class, ['path' => $path, 'slug' => $this->slugService->getSlugForFilePath($name)]);
    }
}
