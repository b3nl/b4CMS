<?php

declare(strict_types=1);

namespace b4CMS;

use b4CMS\Console\Commands\{ImportContentCommand, NewPageCommand, NewPostCommand, PublishScheduledContentCommand};
use b4CMS\Contracts\{FrontMatterTransformer, PageRenderer};
use b4CMS\Events\ContentImported;
use b4CMS\Listeners\ClearResponseCache;
use b4CMS\Rendering\PageRendererResolver;
use b4CMS\Services\FrontMatterService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Registers b4CMS: its configuration, publishable files, commands, cache clearing and the configured renderer.
 *
 * The response cache is emptied after every import and, through a schedule entry, every minute for scheduled content.
 *
 * The `b4cms` view namespace holds only the XML and text defaults (sitemap, robots.txt, llms.txt); the page
 * templates belong to the host, in its own `resources/views` under the names the `b4cms.views` map defaults to.
 */
final class B4CMSServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        $events->listen(ContentImported::class, ClearResponseCache::class);
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'b4cms');
        $this->publishes([$this->getConfigPath() => config_path('b4cms.php')], 'b4cms-config');
        $this->publishesMigrations([$this->getMigrationsPath() => database_path('migrations')], 'b4cms-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportContentCommand::class,
                NewPageCommand::class,
                NewPostCommand::class,
                PublishScheduledContentCommand::class,
            ]);
        }
    }

    private function getConfigPath(): string
    {
        return __DIR__ . '/../config/b4cms.php';
    }

    private function getMigrationsPath(): string
    {
        return __DIR__ . '/../database/migrations';
    }

    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom($this->getConfigPath(), 'b4cms');
        $this->app->bind(
            PageRenderer::class,
            static fn (): PageRenderer => app(PageRendererResolver::class)->resolve(),
        );
        $this->app->when(FrontMatterService::class)
            ->needs(FrontMatterTransformer::class)
            ->giveTagged(FrontMatterTransformer::TAG);
        $this->callAfterResolving(
            Schedule::class,
            static fn (Schedule $schedule) => $schedule->command('b4cms:publish-scheduled')->everyMinute(),
        );
    }
}
