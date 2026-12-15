<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Console\Commands;

use b4CMS\Exceptions\MissingContentRouteException;
use b4CMS\Services\ContentScaffoldService;
use b4CMS\Tests\Concerns\{RegistersSeparateContentRoutes, WritesPostFiles};
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * The URL `b4cms:new-post` and `b4cms:new-page` print for a host without the combined content route.
 */
final class DraftNoticeTest extends TestCase
{
    use RegistersSeparateContentRoutes;
    use WritesPostFiles;

    public function test_new_page_on_a_host_without_a_page_route_writes_the_draft_and_warns(): void
    {
        $directory = $this->getPagesDirectory();

        $exitCode = Artisan::call('b4cms:new-page', ['title' => 'Impressum', '--path' => $directory]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Created the draft {$directory}/impressum.md\n"
            . MissingContentRouteException::forPages('b4cms.contents.show', 'b4cms.pages.show')->getMessage() . "\n",
            Artisan::output(),
        );
        self::assertFileExists("{$directory}/impressum.md");
    }

    public function test_new_page_prints_the_url_of_the_page_route(): void
    {
        $this->registerSeparateContentRoutes();
        $directory = $this->getPagesDirectory();

        Artisan::call('b4cms:new-page', ['title' => 'help/Blog', '--path' => $directory]);

        self::assertSame(
            "Created the draft {$directory}/help/blog.md\n"
            . sprintf(ContentScaffoldService::DRAFT_NOTICE, url('/help/blog')) . "\n",
            Artisan::output(),
        );
    }

    public function test_new_post_on_a_host_without_a_post_route_writes_the_draft_and_warns(): void
    {
        $directory = $this->getContentDirectory();

        $exitCode = Artisan::call(
            'b4cms:new-post',
            ['title' => 'Hello World', '--date' => '2026-12-01', '--path' => $directory],
        );

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Created the draft {$directory}/2026-12-01-hello-world.md\n"
            . MissingContentRouteException::forPosts('b4cms.contents.show', 'b4cms.posts.show')->getMessage() . "\n",
            Artisan::output(),
        );
        self::assertFileExists("{$directory}/2026-12-01-hello-world.md");
    }

    public function test_new_post_prints_the_url_of_the_post_route_under_its_prefix(): void
    {
        $this->registerSeparateContentRoutes();
        $directory = $this->getContentDirectory();

        Artisan::call('b4cms:new-post', ['title' => 'Hello World', '--date' => '2026-12-01', '--path' => $directory]);

        self::assertSame(
            "Created the draft {$directory}/2026-12-01-hello-world.md\n"
            . sprintf(
                ContentScaffoldService::DRAFT_NOTICE,
                url('/' . self::POSTS_PREFIX . '/2026-12-01-hello-world'),
            ) . "\n",
            Artisan::output(),
        );
    }
}
