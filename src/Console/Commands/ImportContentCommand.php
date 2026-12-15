<?php

declare(strict_types=1);

namespace b4CMS\Console\Commands;

use b4CMS\Data\ContentDirectory;
use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\ImportException;
use b4CMS\Services\ContentImportService;
use Illuminate\Console\Command;
use Override;

/**
 * Synchronizes the Markdown posts and pages into the database; run it on every deploy and after editing a file.
 *
 * Every import dispatches `ContentImported`, also a failed one, so the host can empty its caches. `cms:import` is
 * the deprecated name of the command, kept for the deploys that still run it.
 */
class ImportContentCommand extends Command
{
    #[Override]
    protected $aliases = ['cms:import'];

    #[Override]
    protected $description = 'Synchronize the Markdown posts and pages of the content directories into the database '
        . '(cms:import is deprecated, use b4cms:import)';

    #[Override]
    protected $signature = 'b4cms:import
        {--posts-path= : The directory with the Markdown posts (defaults to config b4cms.posts_path)}
        {--pages-path= : The directory with the Markdown pages (defaults to config b4cms.pages_path)}';

    private function getDirectory(ContentType $type, string $option, string $configKey): ContentDirectory
    {
        $path = $this->option($option);

        return app(ContentDirectory::class, [
            'type' => $type,
            'path' => is_string($path) && $path !== '' ? $path : config()->string($configKey),
        ]);
    }

    private function getSummary(
        string $label,
        string $directory,
        int $imported,
        int $created,
        int $updated,
        int $unchanged,
        int $deleted,
    ): string {
        return "Imported {$imported} {$label} from {$directory}: {$created} created, "
            . "{$updated} updated, {$unchanged} unchanged, {$deleted} deleted.";
    }

    public function handle(ContentImportService $contentImportService): int
    {
        $directories = [
            $this->getDirectory(ContentType::POST, 'posts-path', 'b4cms.posts_path'),
            $this->getDirectory(ContentType::PAGE, 'pages-path', 'b4cms.pages_path'),
        ];

        try {
            $result = $contentImportService->import(...$directories);

            foreach ($directories as $directory) {
                $counts = $result->getResult($directory->type);

                $this->info($this->getSummary(
                    $directory->type->getPluralName(),
                    $directory->path,
                    $counts->getImportedCount(),
                    $counts->created,
                    $counts->updated,
                    $counts->unchanged,
                    $counts->deleted,
                ));
            }

            $exitCode = self::SUCCESS;
        } catch (ImportException $exception) {
            $this->error($exception->getMessage());
            $exitCode = self::FAILURE;
        }

        return $exitCode;
    }
}
