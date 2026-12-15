<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\InvalidContentException;
use b4CMS\Services\ContentFingerprintService;
use b4CMS\Tests\Concerns\WritesPostFiles;
use b4CMS\Tests\TestCase;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\{Carbon, Sleep};

final class ContentFingerprintServiceTest extends TestCase
{
    use RefreshDatabase;
    use WritesPostFiles;

    private const array FRONT_MATTER = ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02'];

    private ContentFingerprintService $contentFingerprintService;

    private function getFingerprint(): string
    {
        return $this->contentFingerprintService->getFingerprint(...$this->getContentDirectories());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->contentFingerprintService = app(ContentFingerprintService::class);
    }

    public function testConstants(): void
    {
        self::assertSame('b4cms.content-fingerprint', ContentFingerprintService::CACHE_KEY);
        self::assertSame('b4cms.content-fingerprint.lock', ContentFingerprintService::LOCK_KEY);
        self::assertSame(30, ContentFingerprintService::LOCK_SECONDS);
        self::assertSame(10, ContentFingerprintService::LOCK_WAIT_SECONDS);
    }

    public function testGetFingerprintChangesWhenAFileGrowsWithinTheSameSecond(): void
    {
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        touch($path, 1_700_000_000);
        $fingerprint = $this->getFingerprint();

        $this->writePostFile('hello.md', self::FRONT_MATTER, "Some more text.\n");
        touch($path, 1_700_000_000);

        self::assertNotSame(
            $fingerprint,
            $this->getFingerprint(),
        );
    }

    public function testGetFingerprintChangesWhenAFileIsAddedDeletedOrRenamed(): void
    {
        $directory = $this->getContentDirectory();
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        $fingerprints = [$this->getFingerprint()];

        $this->writePostFile('other.md', self::FRONT_MATTER);
        $fingerprints[] = $this->getFingerprint();

        rename($path, "{$directory}/renamed.md");
        $fingerprints[] = $this->getFingerprint();

        unlink("{$directory}/other.md");
        $fingerprints[] = $this->getFingerprint();

        self::assertCount(4, array_unique($fingerprints));
    }

    public function testGetFingerprintChangesWhenAFileIsTouched(): void
    {
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        touch($path, 1_700_000_000);
        $fingerprint = $this->getFingerprint();

        touch($path, 1_700_000_001);

        self::assertNotSame(
            $fingerprint,
            $this->getFingerprint(),
        );
    }

    public function testGetFingerprintChangesWhenAFileMovesBetweenTheDirectories(): void
    {
        $pages = $this->getPagesDirectory();
        $path = $this->writePostFile('moved.md', self::FRONT_MATTER);
        touch($path, 1_700_000_000);
        $inPosts = $this->getFingerprint();

        rename($path, "{$pages}/moved.md");

        self::assertNotSame($inPosts, $this->getFingerprint());
    }

    public function testGetFingerprintChangesWhenANestedPageFileChanges(): void
    {
        $path = $this->writePageFile('help/blog.md', self::FRONT_MATTER);
        touch($path, 1_700_000_000);
        $fingerprint = $this->getFingerprint();

        touch($path, 1_700_000_001);

        self::assertNotSame(
            $fingerprint,
            $this->getFingerprint(),
        );
    }

    public function testGetFingerprintChangesWhenAPageFileChanges(): void
    {
        $path = $this->writePageFile('about.md', self::FRONT_MATTER);
        touch($path, 1_700_000_000);
        $fingerprint = $this->getFingerprint();

        $this->writePageFile('about.md', ['title' => 'Edited'] + self::FRONT_MATTER);
        touch($path, 1_700_000_001);

        self::assertNotSame($fingerprint, $this->getFingerprint());
    }

    public function testGetFingerprintIgnoresOtherFilesAndSubdirectoriesLikeTheImport(): void
    {
        $directory = $this->getContentDirectory();
        $this->writePostFile('hello.md', self::FRONT_MATTER);
        $fingerprint = $this->getFingerprint();

        self::assertMatchesRegularExpression('/\A[0-9a-f]{40}\z/', $fingerprint);

        $this->writeRawPostFile('notes.txt', 'Not a post.');
        mkdir("{$directory}/drafts");
        $this->writePostFile('drafts/later.md', self::FRONT_MATTER);

        self::assertSame($fingerprint, $this->getFingerprint());
    }

    public function testGetFingerprintIgnoresTheGitkeepOfAPagesDirectory(): void
    {
        $fingerprint = $this->getFingerprint();

        $this->writeRawPageFile('.gitkeep', '');

        self::assertSame($fingerprint, $this->getFingerprint());
    }

    public function testImportIfChangedImportsAgainAfterAnEdit(): void
    {
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());

        $this->writePostFile('hello.md', ['title' => 'Edited'] + self::FRONT_MATTER);
        touch($path, time() + 10);
        $result = $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());

        self::assertNotNull($result);
        self::assertSame(1, $result->getResult(ContentType::POST)->updated);
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello', 'title' => 'Edited']);
    }

    public function testImportIfChangedImportsOnceAndThenSkipsTheUnchangedDirectory(): void
    {
        $this->writePostFile('hello.md', self::FRONT_MATTER);

        $result = $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());

        self::assertNotNull($result);
        self::assertSame(1, $result->getResult(ContentType::POST)->created);
        self::assertSame(
            $this->getFingerprint(),
            cache()->get(ContentFingerprintService::CACHE_KEY),
        );
        self::assertNull($this->contentFingerprintService->importIfChanged(...$this->getContentDirectories()));
        $this->assertDatabaseCount('b4cms_contents', 1);
    }

    public function testImportIfChangedKeepsNoFingerprintOfAFailedImportSoTheNextCallRetries(): void
    {
        $path = $this->writeRawPostFile('hello.md', 'No front matter.');

        try {
            $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());
            self::fail('The invalid post was imported.');
        } catch (InvalidContentException $exception) {
            self::assertSame(
                InvalidContentException::forMissingFrontMatter('posts/hello.md')->getMessage(),
                $exception->getMessage(),
            );
        }

        self::assertNull(cache()->get(ContentFingerprintService::CACHE_KEY));

        $this->writePostFile('hello.md', self::FRONT_MATTER);
        touch($path, time() + 10);

        self::assertNotNull($this->contentFingerprintService->importIfChanged(...$this->getContentDirectories()));
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello']);
    }

    public function testImportIfChangedSkipsTheImportARunningRequestFinished(): void
    {
        $this->writePostFile('hello.md', self::FRONT_MATTER);
        $runningImport = cache()->lock(ContentFingerprintService::LOCK_KEY, ContentFingerprintService::LOCK_SECONDS);
        self::assertTrue($runningImport->get());

        Sleep::fake();
        Sleep::whenFakingSleep(function () use ($runningImport): void {
            cache()->forever(
                ContentFingerprintService::CACHE_KEY,
                $this->getFingerprint(),
            );
            $runningImport->release();
        });

        self::assertNull($this->contentFingerprintService->importIfChanged(...$this->getContentDirectories()));
        Sleep::assertSleptTimes(1);
        $this->assertDatabaseCount('b4cms_contents', 0);
    }

    public function testImportIfChangedWaitsForARunningImportAndGivesUp(): void
    {
        $this->freezeTime();
        $startedAt = Carbon::now();
        $this->writePostFile('hello.md', self::FRONT_MATTER);
        self::assertTrue(cache()->lock(ContentFingerprintService::LOCK_KEY, 60)->get());
        Sleep::fake();
        Sleep::syncWithCarbon();

        try {
            $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());
            self::fail('The import did not wait for the running import.');
        } catch (LockTimeoutException) {
            self::assertEqualsWithDelta(
                ContentFingerprintService::LOCK_WAIT_SECONDS,
                $startedAt->diffInMilliseconds(Carbon::now()) / 1000,
                0.5,
            );
        }

        self::assertNull(cache()->get(ContentFingerprintService::CACHE_KEY));
        $this->assertDatabaseCount('b4cms_contents', 0);
    }

    public function testImportIfChangedWithAnUnchangedDirectoryDoesNotWaitForARunningImport(): void
    {
        $this->writePostFile('hello.md', self::FRONT_MATTER);
        $this->contentFingerprintService->importIfChanged(...$this->getContentDirectories());
        self::assertTrue(cache()->lock(ContentFingerprintService::LOCK_KEY, 60)->get());
        Sleep::fake();

        self::assertNull($this->contentFingerprintService->importIfChanged(...$this->getContentDirectories()));
        Sleep::assertNeverSlept();
    }
}
