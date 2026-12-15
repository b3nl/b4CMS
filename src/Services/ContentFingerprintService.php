<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Data\{ContentDirectory, ContentImportResult};
use b4CMS\Exceptions\{ContentDirectoryNotFoundException, InvalidContentException};
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\LockTimeoutException;
use League\CommonMark\Exception\CommonMarkException;
use Throwable;

/**
 * Imports the content directories again once their files changed since the last import.
 *
 * The fingerprint of the directories — the type, path, modification time and size of every `*.md` file — is kept
 * in the cache after each successful import; a different fingerprint means a post or page was added, edited,
 * renamed, moved or deleted.
 */
class ContentFingerprintService
{
    public const string CACHE_KEY = 'b4cms.content-fingerprint';

    /**
     * The cache lock that keeps two requests from importing at the same time.
     */
    public const string LOCK_KEY = self::CACHE_KEY . '.lock';

    /**
     * How long the lock is held at most, should an import never release it.
     */
    public const int LOCK_SECONDS = 30;

    /**
     * How long a request waits for the import of another request before it gives up.
     */
    public const int LOCK_WAIT_SECONDS = 10;

    public function __construct(
        private readonly Repository $cache,
        private readonly ContentFileFinder $contentFileFinder,
        private readonly ContentImportService $contentImportService,
    ) {
        // just promotions
    }

    /**
     * Returns the fingerprint of the files of the directories, read as the import reads them (pages nested too).
     *
     * @throws ContentDirectoryNotFoundException If a directory does not exist.
     *
     * @return string
     */
    public function getFingerprint(ContentDirectory ...$directories): string
    {
        $lines = [];

        // The type tells a file in one directory from the same one in the other.
        foreach ($directories as $directory) {
            foreach ($this->contentFileFinder->getFiles($directory) as $file) {
                $lines[] = implode(
                    '|',
                    [$directory->type->value, $file->getRelativePathname(), $file->getMTime(), $file->getSize()],
                );
            }
        }

        return sha1(implode("\n", $lines));
    }

    /**
     * Imports the directories and stores the fingerprint their files had before the import.
     *
     * A file changed during the import thus differs from the stored fingerprint and is imported by the next call.
     *
     * @param string $fingerprint
     * @param ContentDirectory[] $directories
     *
     * @throws CommonMarkException If a body cannot be rendered.
     * @throws ContentDirectoryNotFoundException If a directory does not exist.
     * @throws InvalidContentException If a file is invalid, two files share a slug or a slug is reserved.
     * @throws Throwable If the transaction fails.
     *
     * @return ContentImportResult
     */
    private function import(string $fingerprint, array $directories): ContentImportResult
    {
        $result = $this->contentImportService->import(...$directories);
        $this->cache->forever(self::CACHE_KEY, $fingerprint);

        return $result;
    }

    /**
     * Imports the directories if their fingerprint differs from the one of the last successful import.
     *
     * The import runs inside a cache lock, so concurrent requests import once; the fingerprint is stored only after
     * a successful import, so a failed one is retried by the next call.
     *
     * @throws CommonMarkException If a body cannot be rendered.
     * @throws ContentDirectoryNotFoundException If a directory does not exist.
     * @throws InvalidContentException If a file is invalid, two files share a slug or a slug is reserved.
     * @throws LockTimeoutException If another import holds the lock for too long.
     * @throws Throwable If the transaction fails.
     *
     * @return ContentImportResult|null The result of the import, or null if the directories are unchanged.
     */
    public function importIfChanged(ContentDirectory ...$directories): ?ContentImportResult
    {
        $fingerprint = $this->getFingerprint(...$directories);

        return $this->isStored($fingerprint) ? null : $this->cache->withoutOverlapping(
            self::LOCK_KEY,
            // Another request may have imported the same files while this one waited for the lock.
            fn (): ?ContentImportResult => $this->isStored($fingerprint)
                ? null
                : $this->import($fingerprint, $directories),
            self::LOCK_SECONDS,
            self::LOCK_WAIT_SECONDS,
        );
    }

    /**
     * Is the fingerprint the one of the last successful import?
     *
     * Impure: another request may store a fingerprint between two calls.
     *
     * @param string $fingerprint
     * @phpstan-impure
     *
     * @return bool
     */
    private function isStored(string $fingerprint): bool
    {
        return $this->cache->get(self::CACHE_KEY) === $fingerprint;
    }
}
