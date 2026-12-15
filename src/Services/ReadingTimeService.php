<?php

declare(strict_types=1);

namespace b4CMS\Services;

class ReadingTimeService
{
    public const int WORDS_PER_MINUTE = 200;

    public function getMinutes(string $html): int
    {
        $prose = html_entity_decode(strip_tags((string) preg_replace('~<pre\b.*?</pre>~is', ' ', $html)));
        $words = count(preg_split('/\s+/u', $prose, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }
}
