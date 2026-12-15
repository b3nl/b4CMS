<?php

declare(strict_types=1);

namespace b4CMS\Services;

use DateTimeInterface;
use IntlDateFormatter;

/**
 * Formats the dates of the posts in the locale and time zone of the blog, e.g. "26. März 2026".
 *
 * The format is the one the former Astro blog got from the browser's `toLocaleDateString` (ICU).
 */
class DateFormatService
{
    /**
     * The ICU pattern of a date: day, abbreviated month, year.
     */
    public const string DATE_PATTERN = 'd. MMM y';

    /**
     * The ICU pattern of a month: its full name.
     */
    public const string MONTH_PATTERN = 'MMMM';

    /**
     * The ICU pattern of a time: hours and minutes.
     */
    public const string TIME_PATTERN = 'HH:mm';

    /**
     * Formats a date with an ICU pattern in the locale and time zone of the blog.
     *
     * @param DateTimeInterface $date
     * @param string $pattern
     *
     * @return string
     */
    private function format(DateTimeInterface $date, string $pattern): string
    {
        $formatter = app(IntlDateFormatter::class, [
            'locale' => config()->string('b4cms.locale'),
            'dateType' => IntlDateFormatter::NONE,
            'timeType' => IntlDateFormatter::NONE,
            'timezone' => config()->string('b4cms.timezone'),
            'calendar' => null,
            'pattern' => $pattern,
        ]);

        return (string) $formatter->format($date);
    }

    /**
     * Formats the date, e.g. "26. März 2026".
     *
     * @param DateTimeInterface $date
     *
     * @return string
     */
    public function formatDate(DateTimeInterface $date): string
    {
        return $this->format($date, self::DATE_PATTERN);
    }

    /**
     * Formats the name of the month, e.g. "März".
     *
     * @param DateTimeInterface $date
     *
     * @return string
     */
    public function formatMonth(DateTimeInterface $date): string
    {
        return $this->format($date, self::MONTH_PATTERN);
    }

    /**
     * Formats the time of day, e.g. "11:00".
     *
     * @param DateTimeInterface $date
     *
     * @return string
     */
    public function formatTime(DateTimeInterface $date): string
    {
        return $this->format($date, self::TIME_PATTERN);
    }
}
