<?php

declare(strict_types=1);

namespace b4CMS\Services;

use League\CommonMark\Extension\Embed\{Embed, EmbedAdapterInterface};

/**
 * Turns a bare YouTube URL on a line of its own into a privacy-enhanced, lazily loaded player.
 *
 * Only `youtube.com/watch?v=…`, `youtube.com/shorts/…` and `youtu.be/…` URLs with a valid video id are embedded, a
 * `t` or `start` offset is kept; every other URL is left alone, so CommonMark's `fallback` renders it as a link. No
 * HTTP request is made.
 */
class YouTubeEmbedAdapter implements EmbedAdapterInterface
{
    /**
     * The browser features the player may use; no autoplay.
     */
    private const string ALLOWED_FEATURES = 'accelerometer; clipboard-write; encrypted-media; gyroscope; '
        . 'picture-in-picture; web-share';

    /**
     * The player markup: class, source, title and allowed features.
     */
    private const string EMBED_CODE = '<iframe class="%s" src="%s" title="%s" loading="lazy" allow="%s" '
        . 'referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';

    /**
     * The URL the video id is appended to.
     */
    public const string EMBED_HOST = 'https://www.youtube-nocookie.com/embed/';

    public const string HTML_CLASS = 'youtube-embed';

    private const string SHORTS_PATH = '/shorts/';

    /**
     * A time offset: seconds (`90`, `90s`) or hours, minutes and seconds (`1h2m3s`).
     *
     * At most six digits per unit, so the seconds stay an integer; a longer offset is ignored.
     */
    private const string TIME_PATTERN
        = '/\A(?:(?<hours>\d{1,6})h)?(?:(?<minutes>\d{1,6})m)?(?:(?<seconds>\d{1,6})s?)?\z/';

    /**
     * The accessible name of the player.
     */
    private const string TITLE = 'YouTube video';

    private const string VIDEO_ID_PATTERN = '/\A[A-Za-z0-9_-]{11}\z/';

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    private function getEmbedCode(string $videoId, ?int $startSeconds): string
    {
        $source = self::EMBED_HOST . $videoId . ($startSeconds > 0 ? '?start=' . $startSeconds : '');

        return sprintf(
            self::EMBED_CODE,
            $this->escapeAttribute(self::HTML_CLASS),
            $this->escapeAttribute($source),
            $this->escapeAttribute(self::TITLE),
            $this->escapeAttribute(self::ALLOWED_FEATURES),
        );
    }

    private function getSeconds(int $hours, int $minutes, int $seconds): int
    {
        return $hours * 3600 + $minutes * 60 + $seconds;
    }

    /**
     * Returns the offset of a `t` or `start` parameter in the query, or of `t` in the fragment; null for none.
     *
     * @param mixed[] $query
     * @param mixed[] $fragment
     *
     * @return int|null
     */
    private function getStartSeconds(array $query, array $fragment): ?int
    {
        $time = $query['t'] ?? $query['start'] ?? $fragment['t'] ?? '';
        $matches = [];
        $isTime = is_string($time) && preg_match(self::TIME_PATTERN, $time, $matches, PREG_UNMATCHED_AS_NULL) === 1;

        return $isTime
            ? $this->getSeconds((int) $matches['hours'], (int) $matches['minutes'], (int) $matches['seconds'])
            : null;
    }

    /**
     * Returns the valid video id of a URL by its host, path and query; nothing for any other URL.
     *
     * @param string $host
     * @param string $path
     * @param mixed[] $query
     *
     * @return string|null
     */
    private function getVideoId(string $host, string $path, array $query): ?string
    {
        $candidate = match ($host) {
            'youtu.be' => ltrim($path, '/'),
            'youtube.com', 'www.youtube.com' => match (true) {
                $path === '/watch' => $query['v'] ?? null,
                str_starts_with($path, self::SHORTS_PATH) => substr($path, strlen(self::SHORTS_PATH)),
                default => null,
            },
            default => null,
        };

        return is_string($candidate) && preg_match(self::VIDEO_ID_PATTERN, $candidate) === 1 ? $candidate : null;
    }

    /**
     * Sets the player markup of every embed whose URL is a YouTube video.
     *
     * @param Embed[] $embeds
     *
     * @return void
     */
    public function updateEmbeds(array $embeds): void
    {
        foreach ($embeds as $embed) {
            $parts = parse_url($embed->getUrl());
            $parts = is_array($parts) ? $parts : [];
            parse_str($parts['query'] ?? '', $query);
            parse_str($parts['fragment'] ?? '', $fragment);

            $videoId = $this->getVideoId(strtolower($parts['host'] ?? ''), $parts['path'] ?? '', $query);

            if ($videoId !== null) {
                $embed->setEmbedCode($this->getEmbedCode($videoId, $this->getStartSeconds($query, $fragment)));
            }
        }
    }
}
