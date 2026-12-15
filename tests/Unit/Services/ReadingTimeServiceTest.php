<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Services\ReadingTimeService;
use b4CMS\Tests\TestCase;

final class ReadingTimeServiceTest extends TestCase
{
    private ReadingTimeService $readingTimeService;

    private function getWords(int $count, string $word = 'word'): string
    {
        return implode(' ', array_fill(0, $count, $word));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->readingTimeService = app(ReadingTimeService::class);
    }

    public function testGetMinutesCountsUnicodeWords(): void
    {
        $html = '<p>' . $this->getWords(ReadingTimeService::WORDS_PER_MINUTE, 'Äpfel') . '</p>';

        self::assertSame(1, $this->readingTimeService->getMinutes($html));
        self::assertSame(2, $this->readingTimeService->getMinutes($html . ' <p>Größe</p>'));
    }

    public function testGetMinutesDecodesEntitiesAndIgnoresTags(): void
    {
        $html = '<p>' . $this->getWords(ReadingTimeService::WORDS_PER_MINUTE - 1) . '&nbsp;<em>x</em></p>';

        self::assertSame(1, $this->readingTimeService->getMinutes($html));
        self::assertSame(
            2,
            $this->readingTimeService->getMinutes($html . ' <a href="https://example.com/a b c">y</a>'),
        );
    }

    public function testGetMinutesIgnoresCodeBlocks(): void
    {
        $html = '<p>' . $this->getWords(ReadingTimeService::WORDS_PER_MINUTE) . "</p>\n<PRE class=\"x\"><code>\n"
            . $this->getWords(500, 'code') . "\n</code></PRE>\n";

        self::assertSame(1, $this->readingTimeService->getMinutes($html));
    }

    public function testGetMinutesIsAtLeastOne(): void
    {
        self::assertSame(1, $this->readingTimeService->getMinutes(''));
    }

    public function testGetMinutesRoundsUp(): void
    {
        self::assertSame(
            2,
            $this->readingTimeService->getMinutes(
                '<p>' . $this->getWords(ReadingTimeService::WORDS_PER_MINUTE + 1) . '</p>',
            ),
        );
    }

    public function testWordsPerMinute(): void
    {
        self::assertSame(200, ReadingTimeService::WORDS_PER_MINUTE);
    }
}
