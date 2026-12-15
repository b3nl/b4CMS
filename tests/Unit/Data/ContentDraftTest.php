<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Data;

use b4CMS\Data\ContentDraft;
use b4CMS\Tests\TestCase;

final class ContentDraftTest extends TestCase
{
    public function testConstructorKeepsThePathAndTheSlug(): void
    {
        $draft = app(ContentDraft::class, ['path' => '/content/pages/help/blog.md', 'slug' => 'help/blog']);

        self::assertSame('/content/pages/help/blog.md', $draft->path);
        self::assertSame('help/blog', $draft->slug);
    }
}
