<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\ContentDirectoryNotFoundException;
use b4CMS\Services\ContentFileFinder;
use b4CMS\Tests\Concerns\WritesPostFiles;
use b4CMS\Tests\TestCase;
use Symfony\Component\Finder\SplFileInfo;

final class ContentFileFinderTest extends TestCase
{
    use WritesPostFiles;

    private ContentFileFinder $contentFileFinder;

    /**
     * Returns the paths of the found files relative to their directory, in the order found.
     *
     * @param ContentType $type
     * @param string $path
     *
     * @return string[]
     */
    private function getRelativePaths(ContentType $type, string $path): array
    {
        return array_map(
            static fn (SplFileInfo $file): string => $file->getRelativePathname(),
            $this->contentFileFinder->getFiles($this->getDirectoryOf($type, $path)),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->contentFileFinder = app(ContentFileFinder::class);
    }

    public function testGetFilesFindsPagesInSubFoldersSortedByPath(): void
    {
        $this->writePageFile('zeta.md', []);
        $this->writePageFile('help/blog.md', []);
        $this->writePageFile('alpha.md', []);
        $this->writeRawPageFile('help/notes.txt', 'Not a page.');
        $this->writeRawPageFile('.gitkeep', '');

        self::assertSame(
            ['alpha.md', 'help/blog.md', 'zeta.md'],
            $this->getRelativePaths(ContentType::PAGE, $this->getPagesDirectory()),
        );
    }

    public function testGetFilesFindsPostsOnlyAtTheTopLevel(): void
    {
        $this->writePostFile('b.md', []);
        $this->writePostFile('a.md', []);
        $this->writePostFile('drafts/later.md', []);
        $this->writeRawPostFile('notes.txt', 'Not a post.');

        self::assertSame(['a.md', 'b.md'], $this->getRelativePaths(ContentType::POST, $this->getContentDirectory()));
    }

    public function testGetFilesRejectsAMissingDirectory(): void
    {
        $path = $this->getPagesDirectory() . '/missing';

        $this->expectExceptionObject(ContentDirectoryNotFoundException::forDirectory($path));

        $this->getRelativePaths(ContentType::PAGE, $path);
    }
}
