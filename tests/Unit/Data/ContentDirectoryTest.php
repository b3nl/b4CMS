<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\ContentDirectory;
use b4CMS\Enums\ContentType;
use b4CMS\Tests\TestCase;

final class ContentDirectoryTest extends TestCase
{
    public function testConstructorKeepsTheTypeAndThePath(): void
    {
        $directory = app(ContentDirectory::class, ['type' => ContentType::PAGE, 'path' => '/content/pages']);

        self::assertSame(ContentType::PAGE, $directory->type);
        self::assertSame('/content/pages', $directory->path);
    }
}
