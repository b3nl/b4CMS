<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Console\Commands;

use b4CMS\Exceptions\ContentScaffoldException;
use b4CMS\Models\Post;
use b4CMS\Services\ContentScaffoldService;
use b4CMS\Tests\Concerns\{RegistersFixedRoutes, WritesPostFiles};
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Group;

final class NewPostCommandTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;
    use WritesPostFiles;

    /**
     * Points the configured content directory at a temporary one that no `--path` of the tests uses.
     *
     * So no run, a broken default included, ever writes into `resources/content/blog`.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();

        config(['b4cms.posts_path' => $this->getContentDirectory() . '/configured']);
    }

    public function test_a_new_post_imports_cleanly_as_a_draft(): void
    {
        $directory = $this->getContentDirectory();
        Artisan::call(
            'b4cms:new-post',
            ['title' => '🚀 Über Shopware', '--date' => '2026-12-01', '--path' => $directory],
        );

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:import', [
            '--posts-path' => $directory,
            '--pages-path' => $this->getPagesDirectory(),
        ]));

        $post = Post::query()->sole();
        self::assertSame('2026-12-01-uber-shopware', $post->slug);
        self::assertSame('🚀 Über Shopware', $post->title);
        self::assertSame(ContentScaffoldService::DESCRIPTION_PLACEHOLDER, $post->description);
        self::assertTrue($post->draft);
    }

    #[Group('owasp-A01')]
    public function test_a_title_with_a_path_cannot_write_outside_the_content_directory(): void
    {
        $directory = $this->getContentDirectory() . '/blog';
        mkdir($directory);

        $exitCode = Artisan::call(
            'b4cms:new-post',
            ['title' => '../%2e%2e/../evil', '--date' => '2026-12-01', '--path' => $directory],
        );

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(["{$directory}/2026-12-01-2-e-2-e-evil.md"], glob("{$directory}/*"));
        self::assertSame(["{$directory}"], glob($this->getContentDirectory() . '/*'));
    }

    public function test_cms_new_post_fails_for_a_title_without_letters(): void
    {
        self::assertSame(
            Command::FAILURE,
            Artisan::call('b4cms:new-post', ['title' => '🧠✨', '--path' => $this->getContentDirectory()]),
        );
        self::assertSame(ContentScaffoldException::forTitleWithoutSlug('🧠✨')->getMessage() . "\n", Artisan::output());
        self::assertSame([], glob($this->getContentDirectory() . '/*'));
    }

    public function test_cms_new_post_fails_for_an_existing_file_and_keeps_it(): void
    {
        $existing = $this->writeRawPostFile('2026-12-01-hello.md', 'Written by hand.');

        $exitCode = Artisan::call(
            'b4cms:new-post',
            ['title' => 'Hello', '--date' => '2026-12-01T09:00:00+01:00', '--path' => $this->getContentDirectory()],
        );

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertSame(ContentScaffoldException::forExistingFile($existing)->getMessage() . "\n", Artisan::output());
        self::assertStringEqualsFile($existing, 'Written by hand.');
    }

    public function test_cms_new_post_fails_for_an_invalid_date(): void
    {
        $exitCode = Artisan::call(
            'b4cms:new-post',
            ['title' => 'Hello', '--date' => 'next blue moon', '--path' => $this->getContentDirectory()],
        );

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertSame("The date [next blue moon] is no ISO 8601 date.\n", Artisan::output());
        self::assertSame([], glob($this->getContentDirectory() . '/*'));
    }

    public function test_cms_new_post_reads_a_date_without_offset_in_the_blog_time_zone(): void
    {
        $directory = $this->getContentDirectory();

        Artisan::call('b4cms:new-post', ['title' => 'Late', '--date' => '2026-12-01T23:30', '--path' => $directory]);

        self::assertFileExists("{$directory}/2026-12-01-late.md");
        self::assertStringContainsString(
            'pubDatetime: 2026-12-01T23:30:00+01:00',
            (string) file_get_contents("{$directory}/2026-12-01-late.md"),
        );
    }

    public function test_cms_new_post_writes_a_post_and_prints_its_path(): void
    {
        $directory = $this->getContentDirectory();
        $slug = '2026-12-01-uber-shopware';
        $path = "{$directory}/{$slug}.md";

        $exitCode = Artisan::call('b4cms:new-post', [
            'title' => 'Über Shopware',
            '--tags' => ' Shopware , ,PHP,',
            '--date' => '2026-12-01T09:00:00+01:00',
            '--path' => $directory,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Created the draft {$path}\n"
            . sprintf(ContentScaffoldService::DRAFT_NOTICE, route('b4cms.contents.show', $slug)) . "\n",
            Artisan::output(),
        );
        self::assertStringContainsString(
            "pubDatetime: 2026-12-01T09:00:00+01:00\ndraft: true\ntags:\n  - Shopware\n  - PHP\n---\n",
            (string) file_get_contents($path),
        );
    }

    public function test_cms_new_post_writes_into_the_configured_directory_at_the_current_time_by_default(): void
    {
        $this->travelTo('2026-11-30T23:30:00Z');
        $directory = config()->string('b4cms.posts_path');
        mkdir($directory);

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:new-post', ['title' => 'Now', '--path' => '']));

        $path = "{$directory}/2026-12-01-now.md";
        self::assertStringContainsString(
            "pubDatetime: 2026-12-01T00:30:00+01:00\ndraft: true\n---\n",
            (string) file_get_contents($path),
        );
    }
}
