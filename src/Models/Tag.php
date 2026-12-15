<?php

declare(strict_types=1);

namespace b4CMS\Models;

use b4CMS\Database\Factories\TagFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Table, UseFactory};
use Illuminate\Database\Eloquent\{Collection, Model};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A tag the front matter of a post files it under; its slug is the kebab case of its name (`backlog-management`).
 *
 * @property-read Collection<int, Post> $posts
 * @property-read int $posts_count The number of listed posts, when loaded by the tag repository.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug'])]
#[Table('b4cms_tags')]
#[UseFactory(TagFactory::class)]
class Tag extends Model
{
    /**
     * Builds Tags for the tests.
     *
     * @use HasFactory<TagFactory>
     */
    use HasFactory;

    /**
     * The posts filed under this tag.
     *
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'b4cms_post_tag');
    }
}
