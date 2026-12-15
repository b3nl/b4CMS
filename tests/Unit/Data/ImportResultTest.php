<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\ImportResult;
use b4CMS\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ImportResultTest extends TestCase
{
    /**
     * Counts with one negative value.
     *
     * @return array<string, array{int, int, int, int}>
     */
    public static function provideNegativeCounts(): array
    {
        return [
            'created' => [-1, 0, 0, 0],
            'updated' => [0, -1, 0, 0],
            'unchanged' => [0, 0, -1, 0],
            'deleted' => [0, 0, 0, -1],
        ];
    }

    public function testConstructorAcceptsZeroCounts(): void
    {
        $result = app(ImportResult::class, ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'deleted' => 0]);

        self::assertSame(0, $result->getImportedCount());
    }

    #[DataProvider('provideNegativeCounts')]
    public function testConstructorRejectsNegativeCounts(int $created, int $updated, int $unchanged, int $deleted): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('The counts of an import cannot be negative.'));

        app(ImportResult::class, [
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'deleted' => $deleted,
        ]);
    }

    public function testGetImportedCountSumsTheImportedPosts(): void
    {
        $result = app(ImportResult::class, ['created' => 1, 'updated' => 2, 'unchanged' => 4, 'deleted' => 8]);

        self::assertSame(7, $result->getImportedCount());
        self::assertSame(8, $result->deleted);
    }
}
