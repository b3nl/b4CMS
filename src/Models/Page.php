<?php

declare(strict_types=1);

namespace b4CMS\Models;

use b4CMS\Database\Factories\PageFactory;
use b4CMS\Enums\ContentType;
use b4CMS\Models\Concerns\IsContent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Table, UseFactory};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A static page (imprint, privacy policy, …) imported from its Markdown file under `resources/content/pages/`.
 *
 * It is served at its slug and listed in the sitemap only, never with the posts; its file is the source of truth. An
 * embedded page is neither: the host loads it into one of its own pages (`PageService::getEmbeddedPages()`).
 *
 * @property-read Page|null $expandedPage
 *
 * @property int $id
 * @property ContentType $type
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $author
 * @property string $body
 * @property string $html
 * @property bool $draft
 * @property CarbonImmutable $published_at
 * @property CarbonImmutable|null $modified_at
 * @property string $source_file
 * @property bool $embedded
 * @property string|null $expanded_page
 * @property string|null $expanded_page_label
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
    'draft',
    'published_at',
    'modified_at',
    'source_file',
    'embedded',
    'expanded_page',
    'expanded_page_label',
])]
#[Table('b4cms_contents')]
#[UseFactory(PageFactory::class)]
class Page extends Model
{
    /**
     * Builds Pages for the tests.
     *
     * @use HasFactory<PageFactory>
     */
    use HasFactory;
    use IsContent;

    public const ContentType CONTENT_TYPE = ContentType::PAGE;

    protected function casts(): array
    {
        return [
            'draft' => 'boolean',
            'embedded' => 'boolean',
            'modified_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'type' => ContentType::class,
        ];
    }

    /**
     * The page that tells the full story of this one, by the slug in `expanded_page`.
     *
     * @return BelongsTo<Page, $this>
     */
    public function expandedPage(): BelongsTo
    {
        return $this->belongsTo(self::class, 'expanded_page', 'slug');
    }
}
