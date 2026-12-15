<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Listeners;

use b4CMS\Events\{ContentImported, ResponseCacheCleared};
use b4CMS\Listeners\ClearResponseCache;
use b4CMS\Models\Post;
use b4CMS\Tests\Concerns\{CachesTheHomePage, WritesPostFiles};
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Artisan, Event};

final class ClearResponseCacheTest extends TestCase
{
    use CachesTheHomePage;
    use RefreshDatabase;
    use WritesPostFiles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerTheCachedHomePage();
    }

    public function test_a_failed_import_empties_the_cache_and_fires_the_event(): void
    {
        Post::factory()->create();
        $this->cacheTheHomePage();
        Event::fake([ResponseCacheCleared::class]);

        self::assertSame(
            Command::FAILURE,
            Artisan::call('b4cms:import', ['--posts-path' => storage_path('framework/testing/missing')]),
        );

        self::assertFalse($this->isTheHomePageCached());
        Event::assertDispatchedTimes(ResponseCacheCleared::class, 1);
    }

    public function test_an_import_empties_the_cache_and_leaves_it_cold(): void
    {
        $this->writePostFile('hello.md', ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $this->cacheTheHomePage();
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:import', $options));

        self::assertFalse($this->isTheHomePageCached());
    }

    public function test_the_listener_is_registered_for_the_event(): void
    {
        Event::fake();

        Event::assertListening(ContentImported::class, ClearResponseCache::class);
    }
}
