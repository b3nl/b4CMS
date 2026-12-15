<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature;

use b4CMS\Tests\TestCase;
use Illuminate\Console\Scheduling\{Event, Schedule};

final class ScheduleTest extends TestCase
{
    public function test_the_provider_schedules_the_scheduled_content_job_every_minute(): void
    {
        $events = array_values(array_filter(
            app(Schedule::class)->events(),
            static fn (Event $event): bool => str_contains($event->command ?? '', 'b4cms:publish-scheduled'),
        ));

        self::assertCount(1, $events);
        self::assertSame('* * * * *', $events[0]->expression);
    }
}
