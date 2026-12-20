<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use b4CMS\Services\FrontMatterService;
use b4CMS\Tests\Fakes\{
    CountingFrontMatterTransformer,
    SeriesFrontMatterTransformer,
    UppercasingFrontMatterTransformer,
};
use b4CMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

final class FrontMatterServiceTest extends TestCase
{
    /**
     * Front matter with any of the transformer's keys, and what the transformer makes of it.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideFrontMatterWithAKeyOfTheTransformer(): array
    {
        return [
            'first key' => [['series' => 'Launch']],
            'second key' => [['part' => 2]],
            'both keys' => [['series' => 'Launch', 'part' => 2]],
            'a key without a value' => [['part' => null]],
        ];
    }

    public function testTransformFrontMatterKeepsTheFrontMatterWithoutTransformers(): void
    {
        $frontMatter = ['teaser' => 'More'];

        self::assertSame(['teaser' => 'More'], app(FrontMatterService::class)->transformFrontMatter($frontMatter));
    }

    public function testTransformFrontMatterRejectsATaggedServiceThatIsNoTransformer(): void
    {
        app()->tag([stdClass::class], FrontMatterTransformer::TAG);

        $this->expectExceptionObject(InvalidTaggedServiceException::forTag(
            FrontMatterTransformer::TAG,
            stdClass::class,
            FrontMatterTransformer::class,
        ));

        app(FrontMatterService::class)->transformFrontMatter([]);
    }

    /**
     * A transformer with keys runs on front matter that has any of them.
     *
     * @param mixed[] $frontMatter
     *
     * @return void
     */
    #[DataProvider('provideFrontMatterWithAKeyOfTheTransformer')]
    public function testTransformFrontMatterRunsATransformerOnFrontMatterWithOneOfItsKeys(array $frontMatter): void
    {
        app()->tag([SeriesFrontMatterTransformer::class], FrontMatterTransformer::TAG);

        self::assertSame(
            [...$frontMatter, 'shapedAsSeries' => true],
            app(FrontMatterService::class)->transformFrontMatter($frontMatter),
        );
    }

    public function testTransformFrontMatterRunsTransformersWithoutKeysOnEveryFrontMatterInTheirOrder(): void
    {
        app()->tag(
            [UppercasingFrontMatterTransformer::class, CountingFrontMatterTransformer::class],
            FrontMatterTransformer::TAG,
        );
        $frontMatter = ['series' => 'launch', 'part' => 2];

        self::assertSame(
            ['series' => 'LAUNCH', 'part' => 2, 'uppercased' => true, 'received' => ['series', 'part', 'uppercased']],
            app(FrontMatterService::class)->transformFrontMatter($frontMatter),
        );
    }

    public function testTransformFrontMatterSkipsATransformerWhenNoneOfItsKeysIsThere(): void
    {
        app()->tag([SeriesFrontMatterTransformer::class], FrontMatterTransformer::TAG);
        $frontMatter = ['teaser' => 'More'];

        self::assertSame(['teaser' => 'More'], app(FrontMatterService::class)->transformFrontMatter($frontMatter));
    }
}
