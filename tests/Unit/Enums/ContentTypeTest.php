<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Enums;

use b4CMS\Enums\ContentType;

final class ContentTypeTest extends EnumTestCase
{
    protected function getEnumClass(): string
    {
        return ContentType::class;
    }

    protected function getExpectedNameValueMap(): array
    {
        return ['PAGE' => 'page', 'POST' => 'post'];
    }

    public function testGetPluralName(): void
    {
        self::assertSame('pages', ContentType::PAGE->getPluralName());
        self::assertSame('posts', ContentType::POST->getPluralName());
    }

    public function testGetQualifiedFileNameNamesTheTypeDirectory(): void
    {
        self::assertSame('pages/about.md', ContentType::PAGE->getQualifiedFileName('about.md'));
        self::assertSame('posts/about.md', ContentType::POST->getQualifiedFileName('about.md'));
        self::assertSame('pages/help/blog.md', ContentType::PAGE->getQualifiedFileName('help/blog.md'));
    }

    public function testIsNestableOnlyForPages(): void
    {
        self::assertTrue(ContentType::PAGE->isNestable());
        self::assertFalse(ContentType::POST->isNestable());
    }
}
