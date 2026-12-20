<?php

declare(strict_types=1);

namespace b4CMS\Models;

use b4CMS\Database\Factories\PostFactory;
use b4CMS\Enums\ContentType;
use b4CMS\Models\Concerns\IsContent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Scope, Table, UseFactory};
use Illuminate\Database\Eloquent\{Builder, Collection, Model};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A blog post imported from its Markdown file under `resources/content/blog/`; its file is the source of truth.
 *
 * @property-read Collection<int, Tag> $tags
 *
 * @property int $id
 * @property ContentType $type
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $author
 * @property string $body
 * @property string $html
 * @property bool $featured
 * @property bool $draft
 * @property CarbonImmutable $published_at
 * @property CarbonImmutable|null $modified_at
 * @property int $reading_minutes
 * @property string|null $og_image
 * @property string|null $canonical_url
 * @property string $source_file
 * @property array<array-key, mixed>|null $front_matter The host's own front matter (null until the next import).
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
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
])]
#[Table('b4cms_contents')]
#[UseFactory(PostFactory::class)]
class Post extends Model
{
    /**
     * Builds Posts for the tests.
     *
     * @use HasFactory<PostFactory>
     */
    use HasFactory;
    use IsContent;

    public const ContentType CONTENT_TYPE = ContentType::POST;

    protected function casts(): array
    {
        return [
            'draft' => 'boolean',
            'featured' => 'boolean',
            'front_matter' => 'array',
            'modified_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'reading_minutes' => 'integer',
            'type' => ContentType::class,
        ];
    }

    /**
     * Orders the posts newest first, by the date they are listed by (their modification, else their publication).
     *
     * @param Builder $query
     *
     * @return void
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByRaw('COALESCE(modified_at, published_at) DESC')->orderByDesc('id');
    }

    /**
     * The tags the post is filed under.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'b4cms_post_tag')->orderBy('slug');
    }
}
