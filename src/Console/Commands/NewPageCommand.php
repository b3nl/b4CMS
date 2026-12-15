<?php

declare(strict_types=1);

namespace b4CMS\Console\Commands;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\{ContentScaffoldException, MissingContentRouteException};
use b4CMS\Services\{ContentScaffoldService, ContentUrlService};
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Override;

/**
 * Writes the draft of a new static page into the pages directory and prints its path.
 *
 * It also prints the URL the page shows at once `draft: true` is removed: drafts are never shown, not even locally.
 */
class NewPageCommand extends Command
{
    #[Override]
    protected $description = 'Write the draft of a new Markdown page into the pages directory';

    #[Override]
    protected $signature = 'b4cms:new-page
        {title : The title, led by its folders ("help/Über den Blog"); their ASCII slugs name the file and the URL}
        {--path= : The directory with the Markdown pages (defaults to config b4cms.pages_path)}';

    public function handle(
        ContentScaffoldService $contentScaffoldService,
        ContentUrlService $contentUrlService,
    ): int {
        $path = $this->option('path');
        $directory = is_string($path) && $path !== '' ? $path : config()->string('b4cms.pages_path');
        $title = $this->argument('title');

        try {
            $draft = $contentScaffoldService->createPage(
                $directory,
                is_string($title) ? $title : '',
                CarbonImmutable::now(),
            );

            $this->info("Created the draft {$draft->path}");
            $this->line(sprintf(
                ContentScaffoldService::DRAFT_NOTICE,
                $contentUrlService->getContentUrl(ContentType::PAGE, $draft->slug),
            ));
            $exitCode = self::SUCCESS;
        } catch (ContentScaffoldException $exception) {
            $this->error($exception->getMessage());
            $exitCode = self::FAILURE;
        } catch (MissingContentRouteException $exception) {
            // The draft is written; only its URL is unknown until the host registers a route for it.
            $this->warn($exception->getMessage());
            $exitCode = self::SUCCESS;
        }

        return $exitCode;
    }
}
