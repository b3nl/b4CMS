<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use b4CMS\Models\{Page, Post};
use b4CMS\Services\FrontMatterService;
use b4CMS\Tests\Fakes\{CountingFrontMatterTransformer, UppercasingFrontMatterTransformer};
use b4CMS\Tests\TestCase;
use stdClass;

final class FrontMatterServiceTest extends TestCase
{
    public function testGetFrontMatterRejectsATaggedServiceThatIsNoTransformer(): void
    {
        app()->tag([stdClass::class], FrontMatterTransformer::TAG);

        $this->expectExceptionObject(InvalidTaggedServiceException::forTag(
            FrontMatterTransformer::TAG,
            stdClass::class,
            FrontMatterTransformer::class,
        ));

        app(FrontMatterService::class)->getFrontMatter(app(Page::class));
    }

    public function testGetFrontMatterReturnsNoneForContentImportedBeforeItWasKept(): void
    {
        self::assertSame([], app(FrontMatterService::class)->getFrontMatter(app(Post::class)));
    }

    public function testGetFrontMatterReturnsTheStoredFrontMatterWithoutTransformers(): void
    {
        $page = app(Page::class, ['attributes' => ['front_matter' => ['teaser' => 'More']]]);

        self::assertSame(['teaser' => 'More'], app(FrontMatterService::class)->getFrontMatter($page));
    }

    public function testGetFrontMatterRunsTheTaggedTransformersInTheirOrder(): void
    {
        app()->tag(
            [UppercasingFrontMatterTransformer::class, CountingFrontMatterTransformer::class],
            FrontMatterTransformer::TAG,
        );
        $post = app(Post::class, ['attributes' => ['front_matter' => ['series' => 'launch', 'part' => 2]]]);

        self::assertSame(
            ['series' => 'LAUNCH', 'part' => 2, 'uppercased' => true, 'received' => ['series', 'part', 'uppercased']],
            app(FrontMatterService::class)->getFrontMatter($post),
        );
    }
}
