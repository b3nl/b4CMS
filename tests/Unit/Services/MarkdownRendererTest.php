<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use b4CMS\Services\{MarkdownRenderer, YouTubeEmbedAdapter};
use b4CMS\Tests\Fakes\{ShoutingFencedCodeRenderer, WhisperingFencedCodeRenderer};
use b4CMS\Tests\TestCase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

final class MarkdownRendererTest extends TestCase
{
    private const string APP_HOST = 'preview.example.test';

    private const string VIDEO_ID = 'ME1qIEG3fpw';

    private MarkdownRenderer $markdownRenderer;

    private string $publicPath;

    /**
     * Links to other sites.
     *
     * @return array<string, array{string}>
     */
    public static function provideExternalLinks(): array
    {
        return [
            'other site' => ['https://example.com'],
            'other site with the blog as subdomain' => ['https://ecommerce-developer.de.example.com/x'],
            'subdomain of the blog' => ['https://shop.ecommerce-developer.de/x'],
        ];
    }

    /**
     * Links to the blog itself.
     *
     * @return array<string, array{string}>
     */
    public static function provideInternalLinks(): array
    {
        return [
            'root-relative' => ['/posts'],
            'blog domain' => ['https://ecommerce-developer.de/x'],
            'blog www domain' => ['https://www.ecommerce-developer.de/x'],
            'host of app.url' => ['https://' . self::APP_HOST . '/x'],
        ];
    }

    /**
     * Image URLs whose size the renderer cannot or must not read from `public/`.
     *
     * @return array<string, array{string}>
     */
    public static function provideUnsizedImageUrls(): array
    {
        return [
            'external' => ['https://example.com/images/photo.png'],
            'protocol-relative' => ['//images/photo.png'],
            'relative' => ['images/photo.png'],
            'missing' => ['/images/missing.png'],
            'no image' => ['/robots.txt'],
        ];
    }

    /**
     * Bare YouTube URLs of the allowed hosts.
     *
     * @return array<string, array{string}>
     */
    public static function provideYouTubeUrls(): array
    {
        return [
            'www' => ['https://www.youtube.com/watch?v=' . self::VIDEO_ID],
            'without www' => ['https://youtube.com/watch?v=' . self::VIDEO_ID],
            'short link' => ['https://youtu.be/' . self::VIDEO_ID],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir() . '/markdown-renderer-' . bin2hex(random_bytes(4));
        File::ensureDirectoryExists("{$this->publicPath}/images");
        $image = imagecreatetruecolor(3, 2);
        imagepng($image, "{$this->publicPath}/images/photo.png");
        File::put("{$this->publicPath}/robots.txt", "User-agent: *\n");
        app()->usePublicPath($this->publicPath);
        config(['app.url' => 'https://' . self::APP_HOST]);

        $this->markdownRenderer = app(MarkdownRenderer::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    public function testBareYouTubeUrlIsEmbedded(): void
    {
        $url = 'https://www.youtube.com/watch?v=' . self::VIDEO_ID;

        $embedded = $this->markdownRenderer->render("Intro\n\n{$url}\n\nOutro\n");
        $inSentence = $this->markdownRenderer->render("Watch {$url} now.\n");

        self::assertStringContainsString('src="' . YouTubeEmbedAdapter::EMBED_HOST . self::VIDEO_ID . '"', $embedded);
        self::assertStringNotContainsString('<iframe', $inSentence);
        self::assertStringContainsString("<a rel=\"noopener\" href=\"{$url}\">{$url}</a>", $inSentence);
    }

    #[DataProvider('provideYouTubeUrls')]
    public function testBareYouTubeUrlsOfEveryAllowedHostAreEmbedded(string $url): void
    {
        self::assertStringContainsString(
            'src="' . YouTubeEmbedAdapter::EMBED_HOST . self::VIDEO_ID . '"',
            $this->markdownRenderer->render("{$url}\n"),
        );
    }

    #[DataProvider('provideExternalLinks')]
    public function testExternalLinksGetNoopener(string $url): void
    {
        $html = $this->markdownRenderer->render("[a link]({$url})\n");

        self::assertSame("<p><a rel=\"noopener\" href=\"{$url}\">a link</a></p>\n", $html);
        self::assertStringNotContainsString('target=', $html);
        self::assertStringNotContainsString('nofollow', $html);
        self::assertStringNotContainsString('noreferrer', $html);
    }

    public function testExternalLinksGetNoopenerWithoutAnAppUrlHost(): void
    {
        config(['app.url' => '']);

        self::assertSame(
            "<p><a rel=\"noopener\" href=\"https://example.com\">a link</a></p>\n",
            $this->markdownRenderer->render("[a link](https://example.com)\n"),
        );
    }

    public function testFootnotesAreRendered(): void
    {
        $html = $this->markdownRenderer->render("Text[^1]\n\n[^1]: Note\n");

        self::assertStringContainsString('class="footnote-ref"', $html);
        self::assertMatchesRegularExpression('~<div class="footnotes"[^>]*>.*<p>Note~s', $html);
    }

    #[DataProvider('provideInternalLinks')]
    public function testInternalLinksGetNoRel(string $url): void
    {
        self::assertSame(
            "<p><a href=\"{$url}\">a link</a></p>\n",
            $this->markdownRenderer->render("[a link]({$url})\n"),
        );
    }

    public function testOtherBareUrlsStayLinks(): void
    {
        $url = 'https://example.com/video';

        $html = $this->markdownRenderer->render("{$url}\n");

        self::assertSame("<p><a rel=\"noopener\" href=\"{$url}\">{$url}</a></p>\n", $html);
        self::assertStringNotContainsString('<iframe', $html);
    }

    public function testRenderAnchorsTheHeadingsFromLevelTwo(): void
    {
        $html = $this->markdownRenderer->render("# Title\n\n## Second Level\n\n###### Sixth Level\n");

        self::assertStringContainsString('<h1>Title</h1>', $html);
        self::assertStringContainsString(
            '<h2 id="second-level">Second Level<a href="#second-level" class="heading-link" aria-hidden="true" '
            . 'tabindex="-1" title="Link to this section">#</a></h2>',
            $html,
        );
        self::assertStringContainsString('<h6 id="sixth-level">', $html);
    }

    #[DataProvider('provideUnsizedImageUrls')]
    public function testRenderGivesOnlyLocalImagesASize(string $url): void
    {
        self::assertSame(
            "<p><img loading=\"lazy\" decoding=\"async\" src=\"{$url}\" alt=\"A photo\" /></p>\n",
            $this->markdownRenderer->render("![A photo]({$url})\n"),
        );
    }

    public function testRenderGivesTheImagesLazyLoadingAndTheirSize(): void
    {
        self::assertSame(
            '<p><img loading="lazy" decoding="async" width="3" height="2" src="/images/photo.png" alt="A photo" />'
            . "</p>\n",
            $this->markdownRenderer->render("![A photo](/images/photo.png)\n"),
        );
    }

    public function testRenderHighlightsFencedCode(): void
    {
        $html = $this->markdownRenderer->render("```php\n\$a = new Foo();\n```\n");

        self::assertStringContainsString('<pre data-lang="php" class="notranslate">', $html);
        self::assertStringContainsString('<span class="hl-keyword">new</span>', $html);
    }

    public function testRenderKeepsInlineHtmlButDropsUnsafeLinks(): void
    {
        $html = $this->markdownRenderer->render("> <cite>A source</cite>\n\n[click](javascript:alert(1))\n");

        self::assertStringContainsString('<cite>A source</cite>', $html);
        self::assertStringNotContainsString('javascript:', $html);
    }

    public function testRenderRefusesATaggedServiceOfAnotherKind(): void
    {
        app()->tag([stdClass::class], FencedCodeRenderer::TAG);

        $this->expectExceptionObject(InvalidTaggedServiceException::forTag(
            FencedCodeRenderer::TAG,
            stdClass::class,
            FencedCodeRenderer::class,
        ));

        $this->markdownRenderer->render('Text');
    }

    public function testRenderRendersACodeBlockOfATaggedLabelWithItsRenderer(): void
    {
        app()->tag([ShoutingFencedCodeRenderer::class], FencedCodeRenderer::TAG);

        self::assertStringStartsWith(
            "<p class=\"shout\">HI</p>\n<pre data-lang=\"php\"",
            $this->markdownRenderer->render("```shout\nhi\n```\n\n```php\necho 1;\n```"),
        );
    }

    public function testRenderRendersACodeBlockWithTheFirstTaggedRendererThatReturnsHtml(): void
    {
        app()->tag(
            [ShoutingFencedCodeRenderer::class, WhisperingFencedCodeRenderer::class],
            FencedCodeRenderer::TAG,
        );

        self::assertSame(
            "<p class=\"shout\">HI</p>\n<p class=\"whisper\">pass</p>\n",
            $this->markdownRenderer->render("```shout\nHi\n```\n\n```shout\npass\n```"),
        );
    }

    public function testRenderReusesItsConverter(): void
    {
        self::assertSame(
            $this->markdownRenderer->render("## Same\n"),
            $this->markdownRenderer->render("## Same\n"),
        );
    }

    public function testRenderSupportsGithubFlavoredMarkdown(): void
    {
        $html = $this->markdownRenderer->render("| a | b |\n|---|---|\n| 1 | 2 |\n\n~~gone~~ https://example.com\n");

        self::assertStringContainsString('<table>', $html);
        self::assertStringContainsString('<del>gone</del>', $html);
        self::assertStringContainsString('<a rel="noopener" href="https://example.com">https://example.com</a>', $html);
    }

    public function testTableOfContentsIsOptIn(): void
    {
        $markdown = "## A\n\n### B\n\n#### C\n";

        $withoutToc = $this->markdownRenderer->render($markdown);
        $withToc = $this->markdownRenderer->render($markdown, true);

        self::assertStringNotContainsString('table-of-contents', $withoutToc);
        self::assertStringStartsWith('<ul class="table-of-contents">', $withToc);
        $toc = strstr($withToc, '<h2', true);
        self::assertIsString($toc);
        self::assertStringContainsString('<a href="#a">A</a>', $toc);
        self::assertStringContainsString('<a href="#b">B</a>', $toc);
        self::assertStringNotContainsString('#c', $toc);
        self::assertSame(substr($withToc, strlen($toc)), $withoutToc);
    }

    public function testTableOfContentsWithoutHeadingsRendersNothing(): void
    {
        $html = $this->markdownRenderer->render("Just text\n", true);

        self::assertStringNotContainsString('table-of-contents', $html);
        self::assertStringNotContainsString('[TOC]', $html);
        self::assertStringContainsString("<p>Just text</p>\n", $html);
    }
}
