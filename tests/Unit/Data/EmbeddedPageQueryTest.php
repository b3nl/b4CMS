<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\EmbeddedPageQuery;
use b4CMS\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class EmbeddedPageQueryTest extends TestCase
{
    /**
     * Folders the pages directory cannot hold as written.
     *
     * @return array<string, array{string}>
     */
    public static function provideInvalidFolders(): array
    {
        return [
            'empty' => [''],
            'leading slash' => ['/start'],
            'trailing slash' => ['start/'],
            'only a slash' => ['/'],
        ];
    }

    public function testConstructorKeepsTheFolder(): void
    {
        self::assertSame('start/features', app(EmbeddedPageQuery::class, ['folder' => 'start/features'])->folder);
    }

    #[DataProvider('provideInvalidFolders')]
    public function testConstructorRejectsAFolderWithOuterSlashesOrNone(string $folder): void
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            "An embedded pages folder lies below the pages directory, without outer slashes; [{$folder}] does not.",
        ));

        app(EmbeddedPageQuery::class, ['folder' => $folder]);
    }
}
