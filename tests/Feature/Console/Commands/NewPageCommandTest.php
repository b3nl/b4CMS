<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Console\Commands;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Exceptions\ContentScaffoldException;
use b4CMS\Models\Page;
use b4CMS\Services\ContentScaffoldService;
use b4CMS\Tests\Concerns\{RegistersFixedRoutes, WritesPostFiles};
use b4CMS\Tests\Fakes\FakePageRenderer;
use b4CMS\Tests\TestCase;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Group;

final class NewPageCommandTest extends TestCase
{
    use RefreshDatabase;
    use RegistersFixedRoutes;
    use WritesPostFiles;

    private FakePageRenderer $renderer;

    private function assertRenderedPage(string $title): void
    {
        $page = $this->renderer->getData()['page'] ?? null;

        self::assertSame('pages.show', $this->renderer->getPage());
        self::assertInstanceOf(Page::class, $page);
        self::assertSame($title, $page->title);
    }

    /**
     * Points the configured pages directory at a temporary one that no `--path` of the tests uses.
     *
     * So no run, a broken default included, ever writes into `resources/content/pages`.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->renderer = new FakePageRenderer();
        $this->app?->instance(PageRenderer::class, $this->renderer);

        config(['b4cms.pages_path' => $this->getPagesDirectory() . '/configured']);
    }

    public function test_a_new_page_imports_and_is_published_once_the_draft_flag_is_removed(): void
    {
        $directory = $this->getPagesDirectory();
        Artisan::call('b4cms:new-page', ['title' => 'Impressum', '--path' => $directory]);
        $importOptions = ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $directory];

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:import', $importOptions));
        self::assertTrue(Page::query()->sole()->draft);
        $this->get('/impressum')->assertNotFound();

        $path = "{$directory}/impressum.md";
        file_put_contents($path, str_replace("draft: true\n", '', (string) file_get_contents($path)));
        Artisan::call('b4cms:import', $importOptions);

        $this->get('/impressum')->assertOk();
        $this->assertRenderedPage('Impressum');
    }

    public function test_a_new_page_of_a_sub_folder_imports_under_its_folders(): void
    {
        $directory = $this->getPagesDirectory();
        Artisan::call('b4cms:new-page', ['title' => 'Hilfe/Über den Blog', '--path' => $directory]);
        $path = "{$directory}/hilfe/uber-den-blog.md";
        file_put_contents($path, str_replace("draft: true\n", '', (string) file_get_contents($path)));

        Artisan::call('b4cms:import', ['--posts-path' => $this->getContentDirectory(), '--pages-path' => $directory]);

        $this->get('/hilfe/uber-den-blog')->assertOk();
        $this->assertRenderedPage('Über den Blog');
    }

    #[Group('owasp-A01')]
    public function test_cms_new_page_fails_for_a_folder_that_leaves_the_pages_directory(): void
    {
        // One folder deep, so even a broken check writes into the temporary directory, where it is found.
        $exitCode = Artisan::call('b4cms:new-page', [
            'title' => '../Impressum',
            '--path' => $this->getPagesDirectory() . '/inner',
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertSame(ContentScaffoldException::forFolderWithoutSlug('..')->getMessage() . "\n", Artisan::output());
        self::assertSame([], app(Filesystem::class)->allFiles($this->getPagesDirectory()));
    }

    public function test_cms_new_page_fails_for_a_title_without_letters(): void
    {
        self::assertSame(
            Command::FAILURE,
            Artisan::call('b4cms:new-page', ['title' => '🧠✨', '--path' => $this->getPagesDirectory()]),
        );
        self::assertSame(ContentScaffoldException::forTitleWithoutSlug('🧠✨')->getMessage() . "\n", Artisan::output());
        self::assertSame([], glob($this->getPagesDirectory() . '/*'));
    }

    public function test_cms_new_page_fails_for_an_existing_file_and_keeps_it(): void
    {
        $existing = $this->writeRawPageFile('impressum.md', 'Written by hand.');

        $exitCode = Artisan::call('b4cms:new-page', ['title' => 'Impressum', '--path' => $this->getPagesDirectory()]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertSame(ContentScaffoldException::forExistingFile($existing)->getMessage() . "\n", Artisan::output());
        self::assertStringEqualsFile($existing, 'Written by hand.');
    }

    public function test_cms_new_page_writes_a_page_and_prints_its_path(): void
    {
        $directory = $this->getPagesDirectory();
        $path = "{$directory}/impressum.md";

        $exitCode = Artisan::call('b4cms:new-page', ['title' => 'Impressum', '--path' => $directory]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Created the draft {$path}\n"
            . sprintf(ContentScaffoldService::DRAFT_NOTICE, route('b4cms.contents.show', 'impressum')) . "\n",
            Artisan::output(),
        );
        self::assertStringContainsString("title: Impressum\n", (string) file_get_contents($path));
    }

    public function test_cms_new_page_writes_a_page_into_the_folders_of_its_title_and_prints_its_url(): void
    {
        $directory = $this->getPagesDirectory();
        $path = "{$directory}/help/blog.md";

        $exitCode = Artisan::call('b4cms:new-page', ['title' => 'help/Blog', '--path' => $directory]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame(
            "Created the draft {$path}\n"
            . sprintf(ContentScaffoldService::DRAFT_NOTICE, url('/help/blog')) . "\n",
            Artisan::output(),
        );
        self::assertStringContainsString("title: Blog\n", (string) file_get_contents($path));
    }

    public function test_cms_new_page_writes_into_the_configured_directory_by_default(): void
    {
        $directory = config()->string('b4cms.pages_path');
        mkdir($directory);

        self::assertSame(Command::SUCCESS, Artisan::call('b4cms:new-page', ['title' => 'Datenschutz', '--path' => '']));

        self::assertFileExists("{$directory}/datenschutz.md");
    }
}
