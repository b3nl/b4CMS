<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature;

use b4CMS\B4CMSServiceProvider;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

final class MigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_migration_creates_one_table_before_the_tables_referencing_it(): void
    {
        $migrations = array_keys(app(Migrator::class)->getMigrationFiles(dirname(__DIR__, 2) . '/database/migrations'));

        self::assertSame([
            '2026_12_04_000000_create_b4cms_contents_table',
            '2026_12_04_000001_create_b4cms_tags_table',
            '2026_12_04_000002_create_b4cms_post_tag_table',
            '2026_12_19_000000_add_embedding_to_b4cms_contents_table',
        ], $migrations);
    }

    public function test_the_migrations_are_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(B4CMSServiceProvider::class, 'b4cms-migrations');

        self::assertSame(
            [realpath(dirname(__DIR__, 2) . '/database/migrations')],
            array_map(realpath(...), array_keys($paths)),
        );
        self::assertSame([database_path('migrations')], array_values($paths));
    }

    public function test_the_migrations_create_the_prefixed_tables(): void
    {
        self::assertTrue(Schema::hasTable('b4cms_contents'));
        self::assertTrue(Schema::hasTable('b4cms_tags'));
        self::assertTrue(Schema::hasTable('b4cms_post_tag'));
        self::assertTrue(Schema::hasColumns('b4cms_contents', [
            'id', 'type', 'slug', 'title', 'description', 'author', 'body', 'html', 'featured', 'draft',
            'published_at', 'modified_at', 'reading_minutes', 'og_image', 'canonical_url', 'source_file',
            'created_at', 'updated_at', 'embedded', 'expanded_page', 'expanded_page_label',
        ]));
        self::assertTrue(Schema::hasColumns('b4cms_tags', ['id', 'name', 'slug', 'created_at', 'updated_at']));
        self::assertTrue(Schema::hasColumns('b4cms_post_tag', ['post_id', 'tag_id']));
    }

    public function test_the_slug_of_the_contents_is_unique(): void
    {
        $uniqueColumns = array_map(
            static fn (array $index): array => $index['columns'],
            array_filter(Schema::getIndexes('b4cms_contents'), static fn (array $index): bool => $index['unique']),
        );

        self::assertContains(['slug'], $uniqueColumns);
    }
}
