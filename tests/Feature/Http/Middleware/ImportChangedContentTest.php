<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Middleware;

use b4CMS\Exceptions\InvalidContentException;
use b4CMS\Http\Middleware\ImportChangedContent;
use b4CMS\Models\Post;
use b4CMS\Tests\Concerns\WritesPostFiles;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\Group;

final class ImportChangedContentTest extends TestCase
{
    use RefreshDatabase;
    use WritesPostFiles;

    private const array FRONT_MATTER = ['title' => 'Hello', 'description' => 'Hi', 'pubDatetime' => '2024-01-02'];

    private function getPostTitle(string $slug): string
    {
        return Post::query()->where('slug', $slug)->firstOrFail()->title;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'b4cms.posts_path' => $this->getContentDirectory(),
            'b4cms.pages_path' => $this->getPagesDirectory(),
            'b4cms.auto_import' => true,
        ]);

        $router = app(Router::class);
        $router->get('/', static fn (): string => 'home')->middleware(ImportChangedContent::class);
        $router->get('posts/{slug}', fn (string $slug): string => $this->getPostTitle($slug))
            ->middleware(ImportChangedContent::class);
    }

    public function test_a_deleted_file_is_removed_on_the_next_request(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        $this->get('posts/hello')->assertOk();

        unlink($path);

        $this->get('posts/hello')->assertNotFound();
        $this->assertDatabaseMissing('b4cms_contents', ['slug' => 'hello']);
    }

    public function test_an_edited_file_is_imported_on_the_next_request_locally(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        $path = $this->writePostFile('hello.md', self::FRONT_MATTER);
        $this->get('posts/hello')->assertOk()->assertSee('Hello');

        $this->writePostFile('hello.md', ['title' => 'Edited in the editor'] + self::FRONT_MATTER);
        touch($path, time() + 10);

        $this->get('posts/hello')->assertOk()->assertSee('Edited in the editor');
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'hello', 'title' => 'Edited in the editor']);
    }

    public function test_an_edited_page_file_shows_its_new_title_on_the_next_request(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        $path = $this->writePageFile('about.md', ['title' => 'About me'] + self::FRONT_MATTER);
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('b4cms_contents', ['slug' => 'about', 'title' => 'About me', 'type' => 'page']);

        $this->writePageFile('about.md', ['title' => 'About the author'] + self::FRONT_MATTER);
        touch($path, time() + 10);

        $this->get('/')->assertOk();
        $this->assertDatabaseHas(
            'b4cms_contents',
            ['slug' => 'about', 'title' => 'About the author', 'type' => 'page'],
        );
    }

    public function test_an_invalid_file_fails_the_request_and_is_retried(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        $post = Post::factory()->create();
        $path = $this->writeRawPostFile('hello.md', 'No front matter.');

        $response = $this->get('/');

        $response->assertInternalServerError();
        self::assertInstanceOf(InvalidContentException::class, $response->exception);
        self::assertSame(
            InvalidContentException::forMissingFrontMatter('posts/hello.md')->getMessage(),
            $response->exception->getMessage(),
        );
        $this->assertModelExists($post);

        $this->writePostFile('hello.md', self::FRONT_MATTER);
        touch($path, time() + 10);

        $this->get('posts/hello')->assertOk();
        $this->assertModelMissing($post);
    }

    public function test_local_requests_do_not_import_while_the_auto_import_is_off(): void
    {
        app()->detectEnvironment(static fn (): string => 'local');
        config(['b4cms.auto_import' => false]);
        $this->writePostFile('hello.md', self::FRONT_MATTER);

        $this->get('posts/hello')->assertNotFound();
        $this->assertDatabaseCount('b4cms_contents', 0);
    }

    #[Group('owasp-A02')]
    public function test_production_requests_never_import(): void
    {
        app()->detectEnvironment(static fn (): string => 'production');
        $this->writePostFile('hello.md', self::FRONT_MATTER);

        $this->get('posts/hello')->assertNotFound();
        $this->assertDatabaseCount('b4cms_contents', 0);
    }

    #[Group('owasp-A02')]
    public function test_production_requests_never_read_the_content_directory(): void
    {
        app()->detectEnvironment(static fn (): string => 'production');
        config(['b4cms.posts_path' => $this->getContentDirectory() . '/does-not-exist']);
        $post = Post::factory()->create();

        $this->get('posts/' . $post->slug)->assertOk()->assertSee($post->title);
        $this->assertModelExists($post);
    }
}
