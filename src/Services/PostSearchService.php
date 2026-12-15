<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Models\Post;
use Illuminate\Database\Eloquent\Collection;

/**
 * Matches posts against a search term, as forgiving as the Fuse.js search of the former Astro blog.
 *
 * Every word of the term must occur in the title, the description or the body, in any order and case. A word may
 * also be misspelt against a word of the title or the description: by one letter per four letters, by two at most.
 */
class PostSearchService
{
    /**
     * The letters of a word of the term per letter it may get wrong.
     */
    private const int LETTERS_PER_TYPO = 4;

    /**
     * The most letters a word of the term may get wrong.
     */
    private const int MAX_TYPOS = 2;

    /**
     * Returns the posts that match every word of the term, in their given order; an empty term matches every post.
     *
     * @phpstan-param Collection<int, Post> $posts
     *
     * @param Collection $posts
     * @param string $term
     *
     * @return Collection<int, Post>
     */
    public function filterMatching(Collection $posts, string $term): Collection
    {
        $words = $this->getWords($term, '/\s+/u');

        return $posts->filter(fn (Post $post): bool => $this->isMatching($post, $words))->values();
    }

    /**
     * Returns the lower-cased words of a text, split by the given pattern.
     *
     * @param string $text
     * @param string $separator
     *
     * @return string[]
     */
    private function getWords(string $text, string $separator): array
    {
        return str($text)
            ->lower()
            ->split($separator)
            ->filter(static fn (string $word): bool => $word !== '')
            ->values()
            ->all();
    }

    /**
     * Checks whether a word is at most as many letters off one of the candidates as its length allows.
     *
     * @param string $word
     * @param string[] $candidates
     *
     * @return bool
     */
    private function isCloseToAny(string $word, array $candidates): bool
    {
        $allowedTypos = min(self::MAX_TYPOS, intdiv(str($word)->length(), self::LETTERS_PER_TYPO));

        return array_any(
            $candidates,
            static fn (string $candidate): bool => levenshtein($word, $candidate) <= $allowedTypos,
        );
    }

    /**
     * Checks whether every word occurs in the post or comes close to a word of its title or description.
     *
     * @param Post $post
     * @param string[] $words
     *
     * @return bool
     */
    private function isMatching(Post $post, array $words): bool
    {
        $text = str("{$post->title} {$post->description} {$post->body}")->lower()->toString();
        $candidates = $this->getWords("{$post->title} {$post->description}", '/[^\p{L}\p{N}]+/u');

        return array_all(
            $words,
            fn (string $word): bool => str_contains($text, $word) || $this->isCloseToAny($word, $candidates),
        );
    }
}
