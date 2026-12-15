<?php

declare(strict_types=1);

namespace b4CMS\Tests\Concerns;

use b4CMS\Data\ContentDirectory;
use b4CMS\Enums\ContentType;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/**
 * Writes Markdown post and page files into temporary content directories that are removed after each test.
 */
trait WritesPostFiles
{
    /**
     * The temporary content directory of the current test.
     */
    private ?string $contentDirectory = null;

    private ?string $pagesDirectory = null;

    /**
     * Returns the temporary posts and pages directories as the import takes them.
     *
     * @return list<ContentDirectory>
     */
    protected function getContentDirectories(): array
    {
        return [
            $this->getDirectoryOf(ContentType::POST, $this->getContentDirectory()),
            $this->getDirectoryOf(ContentType::PAGE, $this->getPagesDirectory()),
        ];
    }

    /**
     * Returns the temporary content directory, creating it on first use.
     *
     * @return string
     */
    protected function getContentDirectory(): string
    {
        if ($this->contentDirectory === null) {
            $this->contentDirectory = storage_path('framework/testing/blog-' . bin2hex(random_bytes(6)));
            app(Filesystem::class)->ensureDirectoryExists($this->contentDirectory);

            $this->beforeApplicationDestroyed(function (): void {
                app(Filesystem::class)->deleteDirectory((string) $this->contentDirectory);
            });
        }

        return $this->contentDirectory;
    }

    protected function getDirectoryOf(ContentType $type, string $path): ContentDirectory
    {
        return app(ContentDirectory::class, ['type' => $type, 'path' => $path]);
    }

    protected function getPagesDirectory(): string
    {
        if ($this->pagesDirectory === null) {
            $this->pagesDirectory = storage_path('framework/testing/pages-' . bin2hex(random_bytes(6)));
            app(Filesystem::class)->ensureDirectoryExists($this->pagesDirectory);

            $this->beforeApplicationDestroyed(function (): void {
                app(Filesystem::class)->deleteDirectory((string) $this->pagesDirectory);
            });
        }

        return $this->pagesDirectory;
    }

    /**
     * Writes a page file with the given front matter and body into the temporary pages directory.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $body
     *
     * @return string The path of the file.
     */
    protected function writePageFile(string $fileName, array $frontMatter, string $body = "Some text.\n"): string
    {
        return $this->writeRawPageFile($fileName, "---\n" . Yaml::dump($frontMatter) . "---\n" . $body);
    }

    /**
     * Writes a post file with the given front matter and body.
     *
     * @param string $fileName
     * @param mixed[] $frontMatter
     * @param string $body
     *
     * @return string The path of the file.
     */
    protected function writePostFile(string $fileName, array $frontMatter, string $body = "Some text.\n"): string
    {
        return $this->writeRawPostFile($fileName, "---\n" . Yaml::dump($frontMatter) . "---\n" . $body);
    }

    /**
     * Writes a page file with the given contents; a file name with folders (`help/blog.md`) creates them.
     *
     * @param string $fileName
     * @param string $contents
     *
     * @return string The path of the file.
     */
    protected function writeRawPageFile(string $fileName, string $contents): string
    {
        $path = $this->getPagesDirectory() . '/' . $fileName;
        app(Filesystem::class)->ensureDirectoryExists(dirname($path));
        app(Filesystem::class)->put($path, $contents);

        return $path;
    }

    /**
     * Writes a post file with the given contents.
     *
     * @param string $fileName
     * @param string $contents
     *
     * @return string The path of the file.
     */
    protected function writeRawPostFile(string $fileName, string $contents): string
    {
        $path = $this->getContentDirectory() . '/' . $fileName;
        app(Filesystem::class)->ensureDirectoryExists(dirname($path));
        app(Filesystem::class)->put($path, $contents);

        return $path;
    }
}
