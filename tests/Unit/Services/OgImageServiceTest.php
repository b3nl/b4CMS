<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Models\Post;
use b4CMS\Services\OgImageService;
use b4CMS\Tests\TestCase;
use GdImage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Locks the layout of the Open Graph images pixel by pixel.
 *
 * The cards are checked by the colours at their edges, the texts against a rendering of the expected lines at their
 * expected baselines with the same fonts.
 */
final class OgImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private const string AUTHOR = 'Jane Doe';

    private const string BLOG_TITLE = 'E-Commerce Developer';

    /**
     * The inner area of the front card, where the texts are drawn.
     */
    private const array CARD_CONTENT = ['x' => 68, 'y' => 52, 'width' => 1049, 'height' => 503];

    private const string ELLIPSIS = ' …';

    private const int FIRST_TITLE_BASELINE = 150;

    /**
     * The fonts the package bundles, drawn with while `b4cms.fonts_path` is null (the default).
     */
    private const string FONTS = __DIR__ . '/../../../resources/fonts';

    private const int FOOTER_BASELINE = 510;

    /**
     * The right edge of the text at the bottom right.
     */
    private const int FOOTER_END = 1072;

    /**
     * IBM Plex Mono advances every glyph by 0.6 em: 16 px at 20 pt.
     */
    private const int FOOTER_GLYPH_ADVANCE = 16;

    private const float FOOTER_SIZE = 20.0;

    private const string HOST = 'blog.example';

    private const int INK = 0x000000;

    private const int LINE_HEIGHT = 76;

    /**
     * The most characters of a title line: 27 glyphs of 35.2 px (0.6 em at 44 pt) fill 950 of the 960 px.
     */
    private const int LINE_LENGTH = 27;

    private const int PAPER = 0xFEFBFB;

    /**
     * The most characters the last line of a cut title keeps, so that the ellipsis still fits into the line.
     */
    private const int ROOM_BEFORE_ELLIPSIS = 25;

    private const int SHADOW = 0xECEBEB;

    private const int TEXT_START = 112;

    private const float TITLE_SIZE = 44.0;

    private OgImageService $ogImageService;

    /**
     * Asserts the texts of the front card: the title lines from the top, the footer texts at the bottom.
     *
     * @param string $png
     * @param string[] $titleLines
     * @param string $footerStart
     * @param string $footerEnd
     *
     * @return void
     */
    private function assertCardTexts(string $png, array $titleLines, string $footerStart, string $footerEnd): void
    {
        $expected = $this->createPaper();

        foreach (array_values($titleLines) as $index => $line) {
            $baseline = self::FIRST_TITLE_BASELINE + $index * self::LINE_HEIGHT;
            $this->drawText($expected, $line, self::TITLE_SIZE, self::TEXT_START, $baseline, 'Bold');
        }

        $footerEndStart = self::FOOTER_END - self::FOOTER_GLYPH_ADVANCE * mb_strlen($footerEnd);
        $this->drawText($expected, $footerStart, self::FOOTER_SIZE, self::TEXT_START, self::FOOTER_BASELINE, 'Regular');
        $this->drawText($expected, $footerEnd, self::FOOTER_SIZE, $footerEndStart, self::FOOTER_BASELINE, 'Bold');

        self::assertSame(
            $this->getCardContentHash($expected),
            $this->getCardContentHash($this->decode($png)),
            'The texts on the card differ from the expected lines.',
        );
    }

    /**
     * Asserts how a title of five lines is cut: after three full lines, the given line ends the title.
     *
     * @param string $lastLine The fourth line of the title, followed by a fifth one.
     * @param string $expectedLastLine The fourth line drawn, with the ellipsis.
     *
     * @return void
     */
    private function assertCutTitle(string $lastLine, string $expectedLastLine): void
    {
        $lines = [...$this->getFullLines('c'), $lastLine, str_repeat('e', self::LINE_LENGTH)];
        $post = Post::factory()->make(['title' => implode(' ', $lines), 'author' => self::AUTHOR]);
        $png = $this->ogImageService->renderPostImage($post);

        $this->assertIsOpenGraphPng($png);
        $this->assertCardTexts(
            $png,
            [$lines[0], $lines[1], $lines[2], $expectedLastLine],
            'by ' . self::AUTHOR,
            self::BLOG_TITLE,
        );
    }

    /**
     * Asserts the binary is a PNG of 1200 × 630 pixels.
     *
     * @param string $png
     *
     * @return void
     */
    private function assertIsOpenGraphPng(string $png): void
    {
        $size = getimagesizefromstring($png);

        self::assertIsArray($size);
        self::assertSame(
            [OgImageService::WIDTH, OgImageService::HEIGHT, 'image/png'],
            [$size[0], $size[1], $size['mime']],
        );
    }

    private function createPaper(): GdImage
    {
        $image = imagecreatetruecolor(OgImageService::WIDTH, OgImageService::HEIGHT);

        self::assertInstanceOf(GdImage::class, $image);
        imagefilledrectangle($image, 0, 0, OgImageService::WIDTH - 1, OgImageService::HEIGHT - 1, self::PAPER);

        return $image;
    }

    private function decode(string $png): GdImage
    {
        $image = imagecreatefromstring($png);

        self::assertInstanceOf(GdImage::class, $image);

        return $image;
    }

    private function drawText(GdImage $image, string $text, float $size, int $left, int $baseline, string $weight): void
    {
        $font = self::FONTS . "/IBMPlexMono-{$weight}.ttf";

        imagettftext($image, $size, 0, $left, $baseline, self::INK, $font, $text);
    }

    private function getCardContentHash(GdImage $image): string
    {
        $content = imagecrop($image, self::CARD_CONTENT);

        self::assertInstanceOf(GdImage::class, $content);
        ob_start();
        imagepng($content);

        return md5((string) ob_get_clean());
    }

    /**
     * Pixels at the edges of the cards and their colours.
     *
     * The front card (4 px border) lies on the shadow card, which is offset by 32 px to the right and 24 px down; the
     * paper fills the rest.
     *
     * @return array<string, array{int, int, int}>
     */
    private function getCardPixels(): array
    {
        return [
            'top left corner' => [0, 0, self::PAPER],
            'bottom right corner' => [OgImageService::WIDTH - 1, OgImageService::HEIGHT - 1, self::PAPER],
            'left of the card' => [63, 450, self::PAPER],
            'card left border' => [64, 450, self::INK],
            'card left border end' => [67, 450, self::INK],
            'card left inside' => [68, 450, self::PAPER],
            'card right inside' => [1116, 450, self::PAPER],
            'card right border' => [1117, 450, self::INK],
            'card right border end' => [1120, 450, self::INK],
            'shadow right of the card' => [1121, 450, self::SHADOW],
            'above the card' => [600, 47, self::PAPER],
            'card top border' => [600, 48, self::INK],
            'card top border end' => [600, 51, self::INK],
            'card top inside' => [600, 52, self::PAPER],
            'card bottom inside' => [600, 554, self::PAPER],
            'card bottom border' => [600, 555, self::INK],
            'card bottom border end' => [600, 558, self::INK],
            'shadow below the card' => [600, 559, self::SHADOW],
            'shadow right inside' => [1148, 450, self::SHADOW],
            'shadow right border' => [1149, 450, self::INK],
            'shadow right border end' => [1152, 450, self::INK],
            'right of the shadow' => [1153, 450, self::PAPER],
            'shadow bottom inside' => [600, 578, self::SHADOW],
            'shadow bottom border' => [600, 579, self::INK],
            'shadow bottom border end' => [600, 582, self::INK],
            'below the shadow' => [600, 583, self::PAPER],
            'left of the shadow' => [95, 570, self::PAPER],
            'shadow left border' => [96, 570, self::INK],
            'shadow left border end' => [99, 570, self::INK],
            'shadow left inside' => [100, 570, self::SHADOW],
            'above the shadow' => [1135, 71, self::PAPER],
            'shadow top border' => [1135, 72, self::INK],
            'shadow top border end' => [1135, 75, self::INK],
            'shadow top inside' => [1135, 76, self::SHADOW],
        ];
    }

    /**
     * Returns title lines that fill a line each, one per letter from "a" to the given letter.
     *
     * @param string $lastLetter
     *
     * @return string[]
     */
    private function getFullLines(string $lastLetter): array
    {
        return array_map(
            static fn (string $letter): string => str_repeat($letter, self::LINE_LENGTH),
            range('a', $lastLetter),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://' . self::HOST,
            'b4cms.author' => self::AUTHOR,
            'b4cms.title' => self::BLOG_TITLE,
        ]);
        $this->ogImageService = app(OgImageService::class);
    }

    public function testDimensionValues(): void
    {
        self::assertSame(1200, OgImageService::WIDTH);
        self::assertSame(630, OgImageService::HEIGHT);
    }

    public function testRenderPostImageCountsCharactersNotBytes(): void
    {
        $line = str_repeat('ä', 13) . ' ' . str_repeat('ö', 13);
        config(['b4cms.title' => 'Grüße']);
        $post = Post::factory()->make(['title' => "{$line} ü", 'author' => self::AUTHOR]);

        $this->assertCardTexts(
            $this->ogImageService->renderPostImage($post),
            [$line, 'ü'],
            'by ' . self::AUTHOR,
            'Grüße',
        );
    }

    public function testRenderPostImageCutsAVeryLongTitle(): void
    {
        $this->assertCutTitle(
            str_repeat('ö', self::LINE_LENGTH),
            str_repeat('ö', self::ROOM_BEFORE_ELLIPSIS) . self::ELLIPSIS,
        );
    }

    public function testRenderPostImageDependsOnTheTitle(): void
    {
        self::assertNotSame(
            $this->ogImageService->renderPostImage(Post::factory()->make(['title' => 'One'])),
            $this->ogImageService->renderPostImage(Post::factory()->make(['title' => 'Two'])),
        );
    }

    public function testRenderPostImageDrawsAPngOfTheOpenGraphSize(): void
    {
        $this->assertIsOpenGraphPng($this->ogImageService->renderPostImage(Post::factory()->make()));
    }

    public function testRenderPostImageDropsTheLastWordOfACutTitleWhereTheEllipsisDoesNotFit(): void
    {
        $words = str_repeat('x', self::ROOM_BEFORE_ELLIPSIS - 1);

        $this->assertCutTitle("{$words} yy", $words . self::ELLIPSIS);
    }

    public function testRenderPostImageGivesAWordLongerThanALineALineOfItsOwn(): void
    {
        $word = str_repeat('w', self::LINE_LENGTH + 3);
        $post = Post::factory()->make(['title' => "{$word} end", 'author' => self::AUTHOR]);

        $this->assertCardTexts(
            $this->ogImageService->renderPostImage($post),
            [$word, 'end'],
            'by ' . self::AUTHOR,
            self::BLOG_TITLE,
        );
    }

    public function testRenderPostImageKeepsATitleOfFourLines(): void
    {
        $lines = $this->getFullLines('d');
        $post = Post::factory()->make(['title' => implode(' ', $lines), 'author' => self::AUTHOR]);

        $this->assertCardTexts(
            $this->ogImageService->renderPostImage($post),
            $lines,
            'by ' . self::AUTHOR,
            self::BLOG_TITLE,
        );
    }

    public function testRenderPostImageKeepsTheLastLineOfACutTitleWhereTheEllipsisFits(): void
    {
        $lastLine = str_repeat('ü', self::ROOM_BEFORE_ELLIPSIS - 5) . ' abcd';

        $this->assertCutTitle($lastLine, $lastLine . self::ELLIPSIS);
    }

    public function testRenderPostImageUsesTheConfiguredFontsPath(): void
    {
        $files = app(Filesystem::class);
        $fonts = storage_path('framework/testing/fonts-' . bin2hex(random_bytes(6)));
        $files->ensureDirectoryExists($fonts);
        // The weights swapped, so the image shows whether these fonts were drawn with.
        $files->copy(self::FONTS . '/IBMPlexMono-Bold.ttf', "{$fonts}/IBMPlexMono-Regular.ttf");
        $files->copy(self::FONTS . '/IBMPlexMono-Regular.ttf', "{$fonts}/IBMPlexMono-Bold.ttf");
        $post = Post::factory()->make();
        $bundled = $this->ogImageService->renderPostImage($post);

        config(['b4cms.fonts_path' => $fonts]);
        $configured = $this->ogImageService->renderPostImage($post);
        $files->deleteDirectory($fonts);

        $this->assertIsOpenGraphPng($configured);
        self::assertNotSame($bundled, $configured);
    }

    public function testRenderPostImageWrapsTheTitleAtItsSpaces(): void
    {
        $fullLine = str_repeat('a', 13) . ' ' . str_repeat('b', 13);
        $post = Post::factory()->make([
            'title' => "  {$fullLine}\n  next   line ",
            'author' => self::AUTHOR,
        ]);

        $this->assertCardTexts(
            $this->ogImageService->renderPostImage($post),
            [$fullLine, 'next line'],
            'by ' . self::AUTHOR,
            self::BLOG_TITLE,
        );
    }

    public function testRenderSiteImageDrawsAPngOfTheOpenGraphSize(): void
    {
        $this->assertIsOpenGraphPng($this->ogImageService->renderSiteImage());
    }

    public function testRenderSiteImagePaintsTheCards(): void
    {
        $image = $this->decode($this->ogImageService->renderSiteImage());

        foreach ($this->getCardPixels() as $pixel => [$column, $row, $color]) {
            self::assertSame($color, imagecolorat($image, $column, $row), "The {$pixel} pixel ({$column}, {$row}).");
        }
    }

    public function testRenderSiteImageWritesTheBlogTitleTheAuthorAndTheHost(): void
    {
        $this->assertCardTexts(
            $this->ogImageService->renderSiteImage(),
            [self::BLOG_TITLE],
            'by ' . self::AUTHOR,
            self::HOST,
        );
    }
}
