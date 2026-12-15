<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Console\Commands;

use b4CMS\Events\ResponseCacheCleared;
use b4CMS\Models\Post;
use b4CMS\Services\ResponseCacheService;
use b4CMS\Tests\Concerns\CachesTheHomePage;
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Artisan, Event};

final class PublishScheduledContentCommandTest extends TestCase
{
    use CachesTheHomePage;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerTheCachedHomePage();
    }

    public function test_it_empties_the_cache_when_a_post_became_visible(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        app(ResponseCacheService::class)->clear();
        Post::factory()->create(['published_at' => '2026-12-04 12:20:00']);
        Carbon::setTestNow('2026-12-04 12:25:00');
        $this->cacheTheHomePage();
        Event::fake([ResponseCacheCleared::class]);

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:publish-scheduled'));

        self::assertSame("Emptied the response cache.\n", Artisan::output());
        self::assertFalse($this->isTheHomePageCached());
        Event::assertDispatchedTimes(ResponseCacheCleared::class, 1);
    }

    public function test_it_reports_that_nothing_became_visible(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        app(ResponseCacheService::class)->clear();
        Post::factory()->create(['published_at' => '2026-12-04 11:00:00']);
        $this->cacheTheHomePage();
        Carbon::setTestNow('2026-12-04 12:05:00');
        Event::fake([ResponseCacheCleared::class]);

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:publish-scheduled'));

        self::assertSame("Nothing became visible.\n", Artisan::output());
        self::assertTrue($this->isTheHomePageCached());
        Event::assertNotDispatched(ResponseCacheCleared::class);
    }

    public function test_the_deprecated_alias_runs_the_command(): void
    {
        Carbon::setTestNow('2026-12-04 12:00:00');
        app(ResponseCacheService::class)->clear();
        $this->cacheTheHomePage();
        Post::factory()->create(['published_at' => '2026-12-04 12:20:00']);
        Carbon::setTestNow('2026-12-04 12:25:00');

        self::assertSame(Command::SUCCESS, Artisan::call('cms:publish-scheduled'));

        self::assertSame("Emptied the response cache.\n", Artisan::output());
        self::assertFalse($this->isTheHomePageCached());
    }
}
