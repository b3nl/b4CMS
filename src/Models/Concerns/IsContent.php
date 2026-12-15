<?php

declare(strict_types=1);

namespace b4CMS\Models\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\{Builder, Model};

/**
 * Makes a model one type of the content in the `b4cms_contents` table.
 *
 * It only ever queries its own type (the `CONTENT_TYPE` constant of the model), sets that type on creation and
 * knows when its content is listed and by which date.
 */
trait IsContent
{
    /**
     * Only content that crossed its listing time in the window: no drafts, published in (after, until] by the clock
     * the `published` scope uses, i.e. shifted by the scheduled-post margin.
     */
    #[Scope]
    protected function becameVisibleBetween(Builder $query, CarbonImmutable $after, CarbonImmutable $until): void
    {
        $margin = config()->integer('b4cms.scheduled_post_margin');

        $query
            ->where('draft', false)
            ->where('published_at', '>', $after->addMinutes($margin))
            ->where('published_at', '<=', $until->addMinutes($margin));
    }

    private static function bootIsContent(): void
    {
        static::addGlobalScope(
            'content_type',
            static fn (Builder $query): Builder => $query->where(
                $query->qualifyColumn('type'),
                static::CONTENT_TYPE,
            ),
        );

        static::creating(static function (Model $model): void {
            $model->setAttribute('type', static::CONTENT_TYPE);
        });
    }

    /**
     * The date the content is listed and dated by: its last modification if it has one, else its publication.
     *
     * @return CarbonImmutable
     */
    public function getDisplayedAt(): CarbonImmutable
    {
        return $this->isModifiedAfterPublication() ? $this->modified_at : $this->published_at;
    }

    /**
     * Is the content modified after it was published?
     *
     * @phpstan-assert-if-true !null $this->modified_at
     *
     * @return bool
     */
    public function isModifiedAfterPublication(): bool
    {
        return $this->modified_at instanceof CarbonImmutable && $this->modified_at->greaterThan($this->published_at);
    }

    /**
     * Only listed content: no drafts, and nothing scheduled beyond the margin unless `b4cms.list_scheduled_posts` is
     * set (locally, to preview scheduled content).
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query
            ->where('draft', false)
            ->unless(
                config()->boolean('b4cms.list_scheduled_posts'),
                fn (Builder $query): Builder => $query->where(
                    'published_at',
                    '<=',
                    now()->addMinutes(config()->integer('b4cms.scheduled_post_margin')),
                ),
            );
    }
}
