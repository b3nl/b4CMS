<?php

declare(strict_types=1);

namespace b4CMS\Console\Commands;

use b4CMS\Enums\ContentType;
use b4CMS\Exceptions\{ContentScaffoldException, MissingContentRouteException};
use b4CMS\Services\{ContentScaffoldService, ContentUrlService};
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Console\Command;
use Override;

/**
 * Writes the draft of a new post into the content directory and prints its path.
 *
 * It also prints the URL the post shows at once `draft: true` is removed: drafts are never shown, not even locally.
 */
class NewPostCommand extends Command
{
    #[Override]
    protected $description = 'Write the draft of a new Markdown post into the content directory';

    #[Override]
    protected $signature = 'b4cms:new-post
        {title : The title of the post; its ASCII slug and the date name the file}
        {--tags= : Comma-separated tags (defaults to none)}
        {--date= : The publication date in ISO 8601, read in config b4cms.timezone without an offset (defaults to now)}
        {--path= : The directory with the Markdown posts (defaults to config b4cms.posts_path)}';

    /**
     * Reads the publication date of the `--date` option, or now without one.
     *
     * @param string $date
     * @throws InvalidFormatException If the option is no date.
     *
     * @return CarbonImmutable
     */
    private function getPublishedAt(string $date): CarbonImmutable
    {
        return $date !== ''
            ? CarbonImmutable::parse($date, config()->string('b4cms.timezone'))
            : CarbonImmutable::now();
    }

    /**
     * Reads the comma-separated tags of the `--tags` option, trimmed and without empty ones.
     *
     * @return string[]
     */
    private function getTags(): array
    {
        $tags = $this->option('tags');

        return array_filter(
            array_map(trim(...), explode(',', is_string($tags) ? $tags : '')),
            static fn (string $tag): bool => $tag !== '',
        );
    }

    public function handle(
        ContentScaffoldService $contentScaffoldService,
        ContentUrlService $contentUrlService,
    ): int {
        $path = $this->option('path');
        $directory = is_string($path) && $path !== '' ? $path : config()->string('b4cms.posts_path');
        $title = $this->argument('title');
        $date = $this->option('date');
        $date = is_string($date) ? $date : '';

        try {
            $draft = $contentScaffoldService->createPost(
                $directory,
                is_string($title) ? $title : '',
                $this->getTags(),
                $this->getPublishedAt($date),
            );

            $this->info("Created the draft {$draft->path}");
            $this->line(sprintf(
                ContentScaffoldService::DRAFT_NOTICE,
                $contentUrlService->getContentUrl(ContentType::POST, $draft->slug),
            ));
            $exitCode = self::SUCCESS;
        } catch (InvalidFormatException) {
            $this->error("The date [{$date}] is no ISO 8601 date.");
            $exitCode = self::FAILURE;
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
