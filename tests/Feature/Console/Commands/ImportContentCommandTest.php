<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Console\Commands;

use b4CMS\Contracts\FrontMatterTransformer;
use b4CMS\Models\{Page, Post};
use b4CMS\Tests\Concerns\{RegistersFixedRoutes, WritesPostFiles};
use b4CMS\Tests\Fakes\SeriesFrontMatterTransformer;
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

final class ImportContentCommandTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;
    use WritesPostFiles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
    }

    public function test_cms_import_is_a_deprecated_alias_of_b4cms_import(): void
    {
        $this->writePostFile('hello.md', ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::SUCCESS, Artisan::call('cms:import', $options));

        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello', 'type' => 'post']);
    }

    public function test_the_command_fails_for_a_missing_pages_directory_and_keeps_the_content(): void
    {
        $post = Post::factory()->create();
        $page = Page::factory()->create();
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => '/does/not/exist'];

        self::assertSame(Command::FAILURE, Artisan::call('b4cms:import', $options));
        self::assertSame("The content directory [/does/not/exist] does not exist.\n", Artisan::output());

        $this->assertModelExists($post);
        $this->assertModelExists($page);
    }

    public function test_the_command_fails_for_a_missing_posts_directory_and_keeps_the_posts(): void
    {
        $post = Post::factory()->create();
        $options = ['--posts-path' => '/does/not/exist', '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::FAILURE, Artisan::call('b4cms:import', $options));
        self::assertSame("The content directory [/does/not/exist] does not exist.\n", Artisan::output());

        $this->assertModelExists($post);
    }

    public function test_the_command_fails_for_a_reserved_page_slug(): void
    {
        $this->writePageFile('search.md', ['title' => 'Search', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::FAILURE, Artisan::call('b4cms:import', $options));
        self::assertSame(
            "The slug [search] of [pages/search.md] is reserved for a fixed route of the site.\n",
            Artisan::output(),
        );

        $this->assertDatabaseCount('b4cms_contents', 0);
    }

    public function test_the_command_fails_for_an_invalid_page_and_keeps_the_content(): void
    {
        $post = Post::factory()->create();
        $this->writeRawPageFile('broken.md', 'No front matter.');
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::FAILURE, Artisan::call('b4cms:import', $options));
        self::assertSame(
            "The file [pages/broken.md] has no front matter block (--- … ---) at its start.\n",
            Artisan::output(),
        );

        $this->assertModelExists($post);
    }

    public function test_the_command_imports_an_embedded_page_and_the_shaped_front_matter_of_the_host(): void
    {
        app()->tag([SeriesFrontMatterTransformer::class], FrontMatterTransformer::TAG);
        $this->writePageFile('start/01-occurrences.md', [
            'title' => 'Occurrences',
            'description' => 'Mark your deployments',
            'pubDatetime' => '2024-01-02',
            'slug' => 'start/occurrences',
            'embed' => true,
            'series' => 'Launch',
        ]);
        $this->writePostFile('hello.md', [
            'title' => 'Hello',
            'description' => 'Hi',
            'pubDatetime' => '2024-01-02',
            'hero' => ['image' => 'launch.png', 'alt' => 'A rocket'],
        ]);
        $options = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $this->getPagesDirectory()];

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:import', $options));

        $page = Page::query()->where('slug', 'start/occurrences')->sole();
        self::assertTrue($page->embedded);
        self::assertSame(['series' => 'Launch', 'shapedAsSeries' => true], $page->front_matter);
        $post = Post::query()->where('slug', 'hello')->sole();
        self::assertSame(['hero' => ['image' => 'launch.png', 'alt' => 'A rocket']], $post->front_matter);
    }

    public function test_the_command_imports_the_configured_directories_by_default(): void
    {
        $this->writePostFile('hello.md', ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $this->writePageFile('about.md', ['title' => 'About', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        config(['b4cms.posts_path' => $this->getContentDirectory(), 'b4cms.pages_path' => $this->getPagesDirectory()]);

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:import', ['--posts-path' => '', '--pages-path' => '']));

        $output = Artisan::output();
        self::assertStringContainsString(' posts from ' . $this->getContentDirectory() . ':', $output);
        self::assertStringContainsString(' pages from ' . $this->getPagesDirectory() . ':', $output);

        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello', 'type' => 'post']);
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'about', 'type' => 'page']);
    }

    public function test_the_command_imports_the_posts_and_pages_of_the_given_directories(): void
    {
        $this->writePostFile('hello.md', ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $this->writePageFile('about.md', ['title' => 'About', 'description' => 'Hi', 'pubDatetime' => '2024-01-02']);
        $this->writePageFile('imprint.md', ['title' => 'Legal', 'description' => 'Hi', 'pubDatetime' => '2024-01-03']);
        $posts = $this->getContentDirectory();
        $pages = $this->getPagesDirectory();

        $exitCode = Artisan::call('b4cms:import', ['--posts-path' => $posts, '--pages-path' => $pages]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Imported 1 posts from {$posts}: 1 created, 0 updated, 0 unchanged, 0 deleted.\n"
            . "Imported 2 pages from {$pages}: 2 created, 0 updated, 0 unchanged, 0 deleted.\n",
            Artisan::output(),
        );

        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello', 'title' => 'Hello', 'type' => 'post']);
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'about', 'title' => 'About', 'type' => 'page']);
    }
}
