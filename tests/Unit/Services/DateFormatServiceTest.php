<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Services\DateFormatService;
use b4CMS\Tests\TestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

final class DateFormatServiceTest extends TestCase
{
    private DateFormatService $dateFormatService;

    /**
     * UTC dates and their German date as the browser formatted them on the Astro blog.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideDates(): array
    {
        return [
            'März is not abbreviated' => ['2026-03-26 10:00:00', '26. März 2026'],
            'Sept. has four letters' => ['2025-09-01 10:00:00', '1. Sept. 2025'],
            'Mai has no dot' => ['2025-05-25 10:00:00', '25. Mai 2025'],
            'late UTC evening is the next day in Berlin' => ['2024-12-31 23:30:00', '1. Jan. 2025'],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->dateFormatService = app(DateFormatService::class);
    }

    public function testDatePatternValues(): void
    {
        self::assertSame('d. MMM y', DateFormatService::DATE_PATTERN);
        self::assertSame('MMMM', DateFormatService::MONTH_PATTERN);
        self::assertSame('HH:mm', DateFormatService::TIME_PATTERN);
    }

    #[DataProvider('provideDates')]
    public function testFormatDate(string $utcDate, string $expected): void
    {
        self::assertSame($expected, $this->dateFormatService->formatDate(CarbonImmutable::parse($utcDate, 'UTC')));
    }

    public function testFormatFollowsTheConfiguredLocaleAndTimeZone(): void
    {
        config(['b4cms.locale' => 'en', 'b4cms.timezone' => 'UTC']);
        $date = CarbonImmutable::parse('2026-03-26 10:00', 'UTC');

        self::assertSame('26. Mar 2026', $this->dateFormatService->formatDate($date));
        self::assertSame('10:00', $this->dateFormatService->formatTime($date));
    }

    public function testFormatMonthNamesTheMonthInTheTimeZoneOfTheBlog(): void
    {
        self::assertSame('März', $this->dateFormatService->formatMonth(CarbonImmutable::parse('2026-03-26', 'UTC')));
        self::assertSame(
            'Januar',
            $this->dateFormatService->formatMonth(CarbonImmutable::parse('2024-12-31 23:30:00', 'UTC')),
        );
    }

    public function testFormatTimeIsInTheTimeZoneOfTheBlog(): void
    {
        $winter = CarbonImmutable::parse('2026-03-26 10:00', 'UTC');
        $summer = CarbonImmutable::parse('2026-07-01 10:30', 'UTC');

        self::assertSame('11:00', $this->dateFormatService->formatTime($winter));
        self::assertSame('12:30', $this->dateFormatService->formatTime($summer));
    }
}
