<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\{ContentImportResult, ImportResult};
use b4CMS\Enums\ContentType;
use b4CMS\Tests\TestCase;
use InvalidArgumentException;
use OutOfBoundsException;

final class ContentImportResultTest extends TestCase
{
    private function createImportResult(int $created): ImportResult
    {
        return app(ImportResult::class, ['created' => $created, 'updated' => 0, 'unchanged' => 0, 'deleted' => 0]);
    }

    public function testConstructorRejectsAKeyThatNamesNoContentType(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('The import result [posts] names no content type.'));

        app(ContentImportResult::class, ['results' => ['posts' => $this->createImportResult(1)]]);
    }

    public function testGetResultRejectsATypeThatWasNotImported(): void
    {
        $result = app(ContentImportResult::class, [
            'results' => [ContentType::POST->value => $this->createImportResult(1)],
        ]);

        $this->expectExceptionObject(new OutOfBoundsException('The import did not import the pages.'));

        $result->getResult(ContentType::PAGE);
    }

    public function testGetResultReturnsTheResultOfAType(): void
    {
        $posts = $this->createImportResult(1);
        $pages = $this->createImportResult(2);

        $result = app(ContentImportResult::class, [
            'results' => [ContentType::POST->value => $posts, ContentType::PAGE->value => $pages],
        ]);

        self::assertSame($posts, $result->getResult(ContentType::POST));
        self::assertSame($pages, $result->getResult(ContentType::PAGE));
    }
}
