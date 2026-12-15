<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Models\Concerns;

use b4CMS\Models\Page;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * The behaviour of the IsContent trait, tested once through Page.
 */
final class IsContentTest extends TestCase
{
    use RefreshDatabase;

    public function testBecameVisibleBetweenFindsOnlyContentCrossingItsListingTimeInTheWindow(): void
    {
        config(['b4cms.scheduled_post_margin' => 15]);
        Page::factory()->create(['published_at' => '2026-12-04 12:19:00']);
        $crossing = Page::factory()->create(['published_at' => '2026-12-04 12:20:00']);
        Page::factory()->create(['published_at' => '2026-12-04 12:21:00']);
        Page::factory()->draft()->create(['published_at' => '2026-12-04 12:20:00']);

        self::assertSame([$crossing->id], Page::query()->becameVisibleBetween(
            CarbonImmutable::parse('2026-12-04 12:04:00'),
            CarbonImmutable::parse('2026-12-04 12:05:00'),
        )->pluck('id')->all());
    }

    public function testGetDisplayedAtIsTheLaterModificationElseThePublication(): void
    {
        $published = CarbonImmutable::parse('2024-01-02 10:00:00');
        $modified = $published->addDay();

        $unmodified = Page::factory()->make(['published_at' => $published]);
        $updated = Page::factory()->make(['published_at' => $published, 'modified_at' => $modified]);
        $backdated = Page::factory()->make(['published_at' => $published, 'modified_at' => $published->subDay()]);
        $sameTime = Page::factory()->make(['published_at' => $published, 'modified_at' => $published]);

        self::assertTrue($published->equalTo($unmodified->getDisplayedAt()));
        self::assertTrue($modified->equalTo($updated->getDisplayedAt()));
        self::assertTrue($published->equalTo($backdated->getDisplayedAt()));
        self::assertFalse($sameTime->isModifiedAfterPublication());
        self::assertTrue($updated->isModifiedAfterPublication());
        self::assertFalse($unmodified->isModifiedAfterPublication());
    }

    public function testPublishedScopeKeepsContentWithinTheScheduledPostMargin(): void
    {
        config(['b4cms.scheduled_post_margin' => 15]);
        $soon = Page::factory()->create(['published_at' => now()->addMinutes(14)]);
        Page::factory()->create(['published_at' => now()->addMinutes(16)]);
        Page::factory()->draft()->create(['published_at' => now()->subDay()]);

        self::assertSame([$soon->id], Page::query()->published()->pluck('id')->all());
    }

    public function testScheduledPostsAreHiddenByDefault(): void
    {
        Page::factory()->scheduled()->create();

        self::assertFalse(config('b4cms.list_scheduled_posts'));
        self::assertSame([], Page::query()->published()->pluck('id')->all());
    }

    public function testScheduledPostsAreListedWhenConfigured(): void
    {
        config(['b4cms.list_scheduled_posts' => true]);
        $scheduled = Page::factory()->scheduled()->create();
        Page::factory()->draft()->scheduled()->create();

        self::assertSame([$scheduled->id], Page::query()->published()->pluck('id')->all());
    }
}
