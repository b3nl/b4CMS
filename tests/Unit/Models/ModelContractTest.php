<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Models;

use b4CMS\Enums\ContentType;
use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The mass assignable attributes and casts of the content models.
 */
final class ModelContractTest extends TestCase
{
    /**
     * Each model with its fillable attributes and its casts.
     *
     * @return array<string, array{class-string<Model>, string[], array<string, string>}>
     */
    public static function provideModels(): array
    {
        return [
            'Post' => [
                Post::class,
                [
                    'slug',
                    'title',
                    'description',
                    'author',
                    'body',
                    'html',
                    'featured',
                    'draft',
                    'published_at',
                    'modified_at',
                    'reading_minutes',
                    'og_image',
                    'canonical_url',
                    'front_matter',
                    'source_file',
                ],
                [
                    'id' => 'int',
                    'draft' => 'boolean',
                    'featured' => 'boolean',
                    'front_matter' => 'array',
                    'modified_at' => 'immutable_datetime',
                    'published_at' => 'immutable_datetime',
                    'reading_minutes' => 'integer',
                    'type' => ContentType::class,
                ],
            ],
            'Page' => [
                Page::class,
                [
                    'slug',
                    'title',
                    'description',
                    'author',
                    'body',
                    'html',
                    'draft',
                    'published_at',
                    'modified_at',
                    'source_file',
                    'embedded',
                    'front_matter',
                ],
                [
                    'id' => 'int',
                    'draft' => 'boolean',
                    'embedded' => 'boolean',
                    'front_matter' => 'array',
                    'modified_at' => 'immutable_datetime',
                    'published_at' => 'immutable_datetime',
                    'type' => ContentType::class,
                ],
            ],
            'Tag' => [Tag::class, ['name', 'slug'], ['id' => 'int']],
        ];
    }

    /**
     * The model declares exactly these fillable attributes and casts.
     *
     * @param string $modelClass
     * @param string[] $fillable
     * @param string[] $casts
     *
     * @return void
     */
    #[DataProvider('provideModels')]
    public function testFillableAndCasts(string $modelClass, array $fillable, array $casts): void
    {
        $model = app($modelClass);
        self::assertInstanceOf(Model::class, $model);

        self::assertSame($fillable, $model->getFillable());
        self::assertSame($casts, $model->getCasts());
    }
}
