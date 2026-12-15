<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Services\YouTubeEmbedAdapter;
use b4CMS\Tests\TestCase;
use Dom\{Element, HTMLDocument};
use League\CommonMark\Extension\Embed\{Embed, EmbedAdapterInterface};
use PHPUnit\Framework\Attributes\{DataProvider, Group};

#[Group('owasp-A05')]
final class YouTubeEmbedAdapterTest extends TestCase
{
    private const string VIDEO_ID = 'ME1qIEG3fpw';

    private EmbedAdapterInterface&YouTubeEmbedAdapter $youTubeEmbedAdapter;

    private function getEmbedCode(string $url): ?string
    {
        $embed = app(Embed::class, ['url' => $url]);

        $this->youTubeEmbedAdapter->updateEmbeds([$embed]);

        return $embed->getEmbedCode();
    }

    /**
     * Returns the iframes of an embed code.
     *
     * @param string|null $embedCode
     *
     * @return list<Element>
     */
    private function getIframes(?string $embedCode): array
    {
        $document = HTMLDocument::createFromString((string) $embedCode, LIBXML_NOERROR);

        return iterator_to_array($document->querySelectorAll('iframe'), false);
    }

    /**
     * URLs of YouTube videos whose id is no valid video id, or that link no video.
     *
     * @return array<string, array{string}>
     */
    public static function provideInvalidVideoUrls(): array
    {
        return [
            'short id' => ['https://www.youtube.com/watch?v=short'],
            'too long id' => ['https://www.youtube.com/watch?v=' . self::VIDEO_ID . 'X'],
            'prefixed id' => ['https://youtu.be/x' . self::VIDEO_ID],
            'markup in the id' => ['https://www.youtube.com/watch?v=ID-with-<script>'],
            'attribute injection in the id' => ['https://www.youtube.com/watch?v="onload=alert(1)'],
            'id with a line break' => ['https://www.youtube.com/watch?v=' . self::VIDEO_ID . '%0A'],
            'list of ids' => ['https://www.youtube.com/watch?v[]=' . self::VIDEO_ID],
            'watch without id' => ['https://www.youtube.com/watch?feature=share'],
            'channel page' => ['https://www.youtube.com/@channel'],
            'short link without id' => ['https://youtu.be/'],
            'unparsable url' => ['https:///watch?v=' . self::VIDEO_ID],
        ];
    }

    /**
     * YouTube URLs and the source of the embedded player, relative to the embed host.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideYouTubeUrls(): array
    {
        $id = self::VIDEO_ID;

        return [
            'watch' => ["https://youtube.com/watch?v={$id}", $id],
            'watch with www' => ["https://www.youtube.com/watch?v={$id}", $id],
            'upper-case host' => ["https://WWW.YouTube.com/watch?v={$id}", $id],
            'time in the fragment' => [
                "https://www.youtube.com/watch?feature=player_detailpage&v={$id}#t=1967s",
                "{$id}?start=1967",
            ],
            'short link with time' => ["https://youtu.be/{$id}?t=90", "{$id}?start=90"],
            'shorts' => ["https://www.youtube.com/shorts/{$id}", $id],
            'one second' => ["https://www.youtube.com/watch?v={$id}&t=1s", "{$id}?start=1"],
            'minutes and seconds' => ["https://www.youtube.com/watch?v={$id}&t=1m30s", "{$id}?start=90"],
            'hours, minutes and seconds' => ["https://www.youtube.com/watch?v={$id}&t=1h2m3s", "{$id}?start=3723"],
            'start parameter' => ["https://www.youtube.com/watch?v={$id}&start=42", "{$id}?start=42"],
            't before start' => ["https://www.youtube.com/watch?v={$id}&start=42&t=90", "{$id}?start=90"],
            'query before fragment' => ["https://www.youtube.com/watch?v={$id}&start=42#t=90", "{$id}?start=42"],
            'no time' => ["https://www.youtube.com/watch?v={$id}&t=0", $id],
            'invalid time' => ["https://www.youtube.com/watch?v={$id}&t=soon", $id],
            'list of times' => ["https://www.youtube.com/watch?v={$id}&t[]=90", $id],
            'longest time' => [
                "https://www.youtube.com/watch?v={$id}&t=999999h999999m999999s",
                "{$id}?start=3660996339",
            ],
            'too many hour digits' => ["https://www.youtube.com/watch?v={$id}&t=1000000h", $id],
            'too many minute digits' => ["https://www.youtube.com/watch?v={$id}&t=1000000m", $id],
            'too many second digits' => ["https://www.youtube.com/watch?v={$id}&t=1000000", $id],
            'overflowing time' => ["https://www.youtube.com/watch?v={$id}&t=99999999999999999999h", $id],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->youTubeEmbedAdapter = app(YouTubeEmbedAdapter::class);
    }

    public function testConstantValues(): void
    {
        self::assertSame('https://www.youtube-nocookie.com/embed/', YouTubeEmbedAdapter::EMBED_HOST);
        self::assertSame('youtube-embed', YouTubeEmbedAdapter::HTML_CLASS);
    }

    public function testEmbedCodeAttributes(): void
    {
        $embedCode = $this->getEmbedCode('https://www.youtube.com/watch?v=' . self::VIDEO_ID);
        $iframes = $this->getIframes($embedCode);

        self::assertStringStartsWith('<iframe ', (string) $embedCode);
        self::assertStringEndsWith('></iframe>', (string) $embedCode);
        self::assertCount(1, $iframes);
        [$iframe] = $iframes;
        self::assertSame(YouTubeEmbedAdapter::HTML_CLASS, $iframe->getAttribute('class'));
        self::assertSame(YouTubeEmbedAdapter::EMBED_HOST . self::VIDEO_ID, $iframe->getAttribute('src'));
        self::assertSame('lazy', $iframe->getAttribute('loading'));
        self::assertNotSame('', (string) $iframe->getAttribute('title'));
        self::assertTrue($iframe->hasAttribute('allowfullscreen'));
        self::assertSame('strict-origin-when-cross-origin', $iframe->getAttribute('referrerpolicy'));
        self::assertStringContainsString('encrypted-media', (string) $iframe->getAttribute('allow'));
        self::assertStringNotContainsString('autoplay', (string) $iframe->getAttribute('allow'));
    }

    #[DataProvider('provideInvalidVideoUrls')]
    public function testInvalidVideoIdStaysALink(string $url): void
    {
        self::assertNull($this->getEmbedCode($url));
    }

    public function testNonYouTubeUrlIsIgnored(): void
    {
        self::assertNull($this->getEmbedCode('https://vimeo.com/1'));
    }

    public function testUpdateEmbedsHandlesEveryEmbed(): void
    {
        $video = app(Embed::class, ['url' => 'https://youtu.be/' . self::VIDEO_ID]);
        $other = app(Embed::class, ['url' => 'https://vimeo.com/1']);
        $second = app(Embed::class, ['url' => 'https://www.youtube.com/shorts/' . self::VIDEO_ID]);

        $this->youTubeEmbedAdapter->updateEmbeds([$video, $other, $second]);

        self::assertNotNull($video->getEmbedCode());
        self::assertNull($other->getEmbedCode());
        self::assertNotNull($second->getEmbedCode());
    }

    #[DataProvider('provideYouTubeUrls')]
    public function testYouTubeUrlVariantsAreEmbedded(string $url, string $source): void
    {
        $iframes = $this->getIframes($this->getEmbedCode($url));

        self::assertCount(1, $iframes);
        self::assertSame(YouTubeEmbedAdapter::EMBED_HOST . $source, $iframes[0]->getAttribute('src'));
    }
}
