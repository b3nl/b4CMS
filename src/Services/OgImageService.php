<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Models\Post;
use GdImage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Draws the Open Graph images (1200 × 630 PNG) shown when a post or the site is shared.
 *
 * The layout follows the former AstroPaper images: a bordered card on a light background with the title in bold
 * IBM Plex Mono, the author at the bottom left and the site title at the bottom right.
 */
class OgImageService
{
    /**
     * The end of a cut title.
     */
    private const string ELLIPSIS = ' …';

    /**
     * The advance of a footer glyph in pixels.
     *
     * IBM Plex Mono advances every glyph by 0.6 em, and GD sizes the 20 pt of the footer at 96 DPI.
     */
    private const int FOOTER_GLYPH_ADVANCE = 16;

    /**
     * The height of an image in pixels.
     */
    public const int HEIGHT = 630;

    /**
     * Red, green and blue of the text and the borders.
     */
    private const array INK = [0x00, 0x00, 0x00];

    /**
     * The most lines of a title; a longer title is cut with an ellipsis.
     */
    private const int MAX_TITLE_LINES = 4;

    /**
     * Red, green and blue of the background and the front card.
     */
    private const array PAPER = [0xFE, 0xFB, 0xFB];

    /**
     * Red, green and blue of the card behind the front card.
     */
    private const array SHADOW = [0xEC, 0xEB, 0xEB];

    /**
     * The most characters of a title line: at 44 pt a glyph advances 35.2 px, and the title block is 960 px wide.
     */
    private const int TITLE_LINE_LENGTH = 27;

    /**
     * The width of an image in pixels.
     */
    public const int WIDTH = 1200;

    /**
     * Allocates a colour given as red, green and blue.
     *
     * @phpstan-param array{int<0, 255>, int<0, 255>, int<0, 255>} $rgb
     *
     * @param GdImage $image
     * @param int[] $rgb
     *
     * @return int
     */
    private function allocateColor(GdImage $image, array $rgb): int
    {
        return (int) imagecolorallocate($image, ...$rgb);
    }

    /**
     * Ends the last line of a cut title with the ellipsis, making room for it within the line.
     *
     * A wrapped line holds at most a line's length, so dropping its last word always makes enough room; a line of a
     * single word is cut within the word instead.
     *
     * @param string $line
     *
     * @return string
     */
    private function appendEllipsis(string $line): string
    {
        $room = self::TITLE_LINE_LENGTH - mb_strlen(self::ELLIPSIS);
        $fitting = mb_strlen($line) > $room ? Str::beforeLast($line, ' ') : $line;

        return mb_substr($fitting, 0, $room) . self::ELLIPSIS;
    }

    /**
     * Draws a filled rectangle with a 4px border.
     *
     * @param GdImage $image
     * @param int[] $box Left, top, right and bottom edge.
     * @param int $fill
     * @param int $border
     *
     * @return void
     */
    private function drawCard(GdImage $image, array $box, int $fill, int $border): void
    {
        [$left, $top, $right, $bottom] = $box;

        imagefilledrectangle($image, $left, $top, $right, $bottom, $border);
        imagefilledrectangle($image, $left + 4, $top + 4, $right - 4, $bottom - 4, $fill);
    }

    /**
     * Returns the path of a font: in `b4cms.fonts_path`, else among the fonts the package bundles.
     *
     * The default is null rather than the package's folder: a published config would resolve a path relative to it
     * against the host.
     *
     * @param string $weight `Bold` or `Regular`.
     *
     * @return string
     */
    private function getFontPath(string $weight): string
    {
        $fontsPath = config('b4cms.fonts_path');

        return (is_string($fontsPath) ? $fontsPath : dirname(__DIR__, 2) . '/resources/fonts')
            . "/IBMPlexMono-{$weight}.ttf";
    }

    /**
     * Draws an image.
     *
     * @throws RuntimeException If GD cannot draw the image.
     *
     * @param string $title
     * @param string $footerStart The text at the bottom left.
     * @param string $footerEnd The text at the bottom right.
     *
     * @return string The PNG.
     */
    private function render(string $title, string $footerStart, string $footerEnd): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);

        if (!($image instanceof GdImage)) {
            throw new RuntimeException('GD cannot create the Open Graph image.');
        }

        // A new true-colour image is black: colourising adds the paper's channels to every pixel. Unlike a rectangle
        // over the whole image, this has no coordinates that could be off by one unnoticed beyond the edges.
        imagefilter($image, IMG_FILTER_COLORIZE, ...self::PAPER);

        $ink = $this->allocateColor($image, self::INK);
        $paper = $this->allocateColor($image, self::PAPER);
        $bold = $this->getFontPath('Bold');
        $regular = $this->getFontPath('Regular');

        $this->drawCard($image, [96, 72, 1152, 582], $this->allocateColor($image, self::SHADOW), $ink);
        $this->drawCard($image, [64, 48, 1120, 558], $paper, $ink);

        $lineHeight = 76;
        $top = 150;

        foreach ($this->wrapTitle($title) as $line) {
            imagettftext($image, 44.0, 0, 112, $top, $ink, $bold, $line);
            $top += $lineHeight;
        }

        imagettftext($image, 20.0, 0, 112, 510, $ink, $regular, $footerStart);
        imagettftext(
            $image,
            20.0,
            0,
            1072 - self::FOOTER_GLYPH_ADVANCE * mb_strlen($footerEnd),
            510,
            $ink,
            $bold,
            $footerEnd,
        );

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * Draws the image of a post: its title and author.
     *
     * @param Post $post
     * @throws RuntimeException If GD cannot draw the image.
     *
     * @return string The PNG.
     */
    public function renderPostImage(Post $post): string
    {
        return $this->render($post->title, "by {$post->author}", config()->string('b4cms.title'));
    }

    /**
     * Draws the image of the site: its title and author.
     *
     * @throws RuntimeException If GD cannot draw the image.
     *
     * @return string The PNG.
     */
    public function renderSiteImage(): string
    {
        return $this->render(
            config()->string('b4cms.title'),
            'by ' . config()->string('b4cms.author'),
            (string) parse_url(config()->string('app.url'), PHP_URL_HOST),
        );
    }

    /**
     * Breaks a title into the lines of the title block at its spaces, cutting it with an ellipsis after the last line.
     *
     * A word longer than a line gets a line of its own.
     *
     * @param string $title
     *
     * @return string[]
     */
    private function wrapTitle(string $title): array
    {
        $lines = [''];

        foreach (str($title)->squish()->explode(' ') as $word) {
            $index = count($lines) - 1;
            $candidate = ltrim("{$lines[$index]} {$word}");

            if ($lines[$index] === '' || mb_strlen($candidate) <= self::TITLE_LINE_LENGTH) {
                $lines[$index] = $candidate;
            } else {
                $lines[] = $word;
            }
        }

        if (count($lines) > self::MAX_TITLE_LINES) {
            $lines = array_slice($lines, 0, self::MAX_TITLE_LINES);
            $lines[self::MAX_TITLE_LINES - 1] = $this->appendEllipsis($lines[self::MAX_TITLE_LINES - 1]);
        }

        return $lines;
    }
}
