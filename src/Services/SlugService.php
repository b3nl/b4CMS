<?php

declare(strict_types=1);

namespace b4CMS\Services;

use Illuminate\Support\Str;

/**
 * Builds the URL slugs of posts and tags exactly like the former Astro blog did, so that no published URL changes.
 */
class SlugService
{
    /**
     * Apostrophes are removed before a value is split into words ("Chesky's" becomes "cheskys").
     */
    private const string APOSTROPHES_PATTERN = "/['\u{2019}]/u";

    /**
     * The characters that separate words: math operators, ASCII and Latin-1 non-letters, punctuation and spaces.
     */
    private const string BREAK_RANGE = '\x{AC}\x{B1}\x{D7}\x{F7}\x{00}-\x{2F}\x{3A}-\x{40}\x{5B}-\x{60}\x{7B}-\x{BF}'
        . '\x{2000}-\x{206F} \t\x{0B}\f\x{A0}\x{FEFF}\n\r\x{2028}\x{2029}\x{1680}\x{180E}\x{202F}\x{205F}\x{3000}';

    /**
     * The combining marks lodash's `deburr()` removes.
     */
    private const string COMBINING_MARKS_PATTERN = '/[\x{0300}-\x{036F}\x{FE20}-\x{FE23}\x{20D0}-\x{20F0}]/u';

    /**
     * Letters lodash's `deburr()` transliterates differently than `Str::ascii()`.
     */
    private const array DEBURRED_LETTERS = [
        'Æ' => 'Ae',
        'Ķ' => 'K',
        'Œ' => 'Oe',
        'Þ' => 'Th',
        'ſ' => 'ss',
    ];

    /**
     * An emoji: a dingbat, a flag or an astral character, with its variation, skin tone and joined characters.
     */
    private const string EMOJI = '(?:[\x{2700}-\x{27BF}]|[\x{1F1E6}-\x{1F1FF}]{2}|[\x{10000}-\x{10FFFF}])'
        . '[\x{FE0E}\x{FE0F}]?' . self::MODIFIER . '?'
        . '(?:\x{200D}(?:[\x{1F1E6}-\x{1F1FF}]{2}|[^\x{10000}-\x{10FFFF}]|[\x{10000}-\x{10FFFF}])'
        . '[\x{FE0E}\x{FE0F}]?' . self::MODIFIER . '?)*';

    /**
     * Characters a slug of a file name keeps: letters, marks, numbers, underscores, hyphens and spaces.
     */
    private const string FILE_NAME_REMOVED_CHARACTERS_PATTERN = '/[^\p{L}\p{M}\p{N}_ -]/u';

    /**
     * The Latin-1 and Latin Extended-A letters lodash's `deburr()` transliterates.
     */
    private const string LATIN_LETTERS_PATTERN = '/[\x{C0}-\x{D6}\x{D8}-\x{F6}\x{F8}-\x{FF}\x{0100}-\x{017F}]/u';

    /**
     * A lower case letter.
     */
    private const string LOWER = '[a-z\x{DF}-\x{F6}\x{F8}-\x{FF}]';

    /**
     * A lower case letter, or any other character that is no break, digit, dingbat, upper case letter or astral.
     */
    private const string LOWER_OR_MISC = '(?:' . self::LOWER . '|' . self::MISC . ')';

    /**
     * A character that is no break, digit, dingbat, letter or astral character: it is part of a word ("™").
     */
    private const string MISC = '[^\x{10000}-\x{10FFFF}' . self::BREAK_RANGE . '\d+\x{2700}-\x{27BF}'
        . 'a-z\x{DF}-\x{F6}\x{F8}-\x{FF}A-Z\x{C0}-\x{D6}\x{D8}-\x{DE}]';

    /**
     * A combining mark or a skin tone modifier.
     */
    private const string MODIFIER = '(?:[\x{0300}-\x{036F}\x{FE20}-\x{FE23}\x{20D0}-\x{20F0}]|[\x{1F3FB}-\x{1F3FF}])';

    private const string NON_ASCII_SLUG_PATTERN = '/[^a-z0-9]+/';

    /**
     * An upper case letter.
     */
    private const string UPPER = '[A-Z\x{C0}-\x{D6}\x{D8}-\x{DE}]';

    /**
     * An upper case letter, or a character that is part of a word.
     */
    private const string UPPER_OR_MISC = '(?:' . self::UPPER . '|' . self::MISC . ')';

    /**
     * The words of a value, as `unicodeWords()` of `lodash.kebabcase` 4.1.1 (the Astro blog) splits them.
     *
     * Camel case humps, upper case runs, numbers and emoji each form a word ("1st" becomes "1", "st"). lodash's
     * contraction suffixes ("'s") are left out: the apostrophes are gone before the split, there as here.
     */
    private const string WORDS_PATTERN = '/' . self::UPPER . '?' . self::LOWER . '+'
        . '(?=[' . self::BREAK_RANGE . ']|' . self::UPPER . '|\z)'
        . '|' . self::UPPER_OR_MISC . '+(?=[' . self::BREAK_RANGE . ']|' . self::UPPER . self::LOWER_OR_MISC . '|\z)'
        . '|' . self::UPPER . '?' . self::LOWER_OR_MISC . '+'
        . '|' . self::UPPER . '+'
        . '|\d+'
        . '|' . self::EMOJI . '/u';

    /**
     * Returns the lower case ASCII kebab case slug of a value, for the file names `cms:new-post` writes.
     *
     * It is the kebab case slug with its Latin letters deburred ("Über" becomes "uber"), every character but ASCII
     * letters and digits turned into one hyphen and no leading or trailing hyphen ("🚀 Review" becomes "review"), so
     * the GitHub slugger of the import leaves it unchanged. A value without any ASCII letter or digit gives "".
     *
     * @param string $value
     *
     * @return string
     */
    public function getAsciiSlug(string $value): string
    {
        return trim((string) preg_replace(self::NON_ASCII_SLUG_PATTERN, '-', $this->getKebabSlug($value)), '-');
    }

    /**
     * Returns the kebab case slug of a value, matching lodash's `kebabCase()` ("AIAgents" becomes "ai-agents").
     *
     * Like lodash, it deburrs the Latin letters, drops the apostrophes, splits the words and lower-cases them; other
     * scripts and emoji stay ("🚀 Review" becomes "🚀-review").
     *
     * @param string $value
     *
     * @return string
     */
    public function getKebabSlug(string $value): string
    {
        $deburred = preg_replace_callback(
            self::LATIN_LETTERS_PATTERN,
            static fn (array $letter): string => self::DEBURRED_LETTERS[$letter[0]] ?? Str::ascii($letter[0]),
            $value,
        ) ?? '';
        $withoutApostrophes = str($deburred)
            ->replaceMatches(self::COMBINING_MARKS_PATTERN, '')
            ->replaceMatches(self::APOSTROPHES_PATTERN, '');

        preg_match_all(self::WORDS_PATTERN, $withoutApostrophes->toString(), $matches);

        return mb_strtolower(implode('-', $matches[0]));
    }

    /**
     * Returns the slug of a post file name, matching the GitHub slugger of Astro's content collections.
     *
     * @param string $fileName The file name without its extension.
     *
     * @return string
     */
    public function getSlugForFileName(string $fileName): string
    {
        return str($fileName)
            ->lower()
            ->replaceMatches(self::FILE_NAME_REMOVED_CHARACTERS_PATTERN, '')
            ->replace(' ', '-')
            ->toString();
    }

    /**
     * Returns the slug of a content file's path relative to its directory, without the extension.
     *
     * Every folder and the file name are slugged like a file name and joined by slashes ("Hilfe/Über uns" becomes
     * "hilfe/über-uns").
     *
     * @param string $path
     *
     * @return string
     */
    public function getSlugForFilePath(string $path): string
    {
        return implode('/', array_map($this->getSlugForFileName(...), explode('/', $path)));
    }
}
