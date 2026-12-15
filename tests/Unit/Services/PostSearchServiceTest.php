<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Models\Post;
use b4CMS\Services\PostSearchService;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\DataProvider;

final class PostSearchServiceTest extends TestCase
{
    private PostSearchService $postSearchService;

    /**
     * Terms and whether they find the post of the test.
     *
     * The post "Shopware-Sessions über Redis" is described as "Laravel in OXID with fragmentcaching" and has an
     * Elasticsearch body.
     *
     * @return array<string, array{string, bool}>
     */
    public static function provideTerms(): array
    {
        return [
            'a word of the title' => ['redis', true],
            'a word of the description' => ['laravel', true],
            'a word of the body' => ['elasticsearch', true],
            'a part of a word' => ['ware', true],
            'upper case' => ['SHOPWARE', true],
            'an umlaut in upper case' => ['ÜBER', true],
            'words in any order, across title, description and body' => ['oxid   Elasticsearch redis', true],
            'one word missing' => ['redis magento', false],
            'a short word misspelt' => ['oxud', true],
            'a short word misspelt twice' => ['oxuf', false],
            'a word of three letters must be exact' => ['rdi', false],
            'a word of seven letters misspelt twice' => ['larvael', false],
            'a long word misspelt twice' => ['shopwrae', true],
            'a long word misspelt three times' => ['shopwxyz', false],
            'a very long word misspelt three times' => ['frogmentcashinq', false],
            'a misspelt word of the body' => ['elastisearch', false],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->postSearchService = app(PostSearchService::class);
    }

    #[DataProvider('provideTerms')]
    public function testFilterMatchingFindsThePostByEveryWordOfTheTerm(string $term, bool $isFound): void
    {
        $post = Post::factory()->make([
            'id' => 1,
            'title' => 'Shopware-Sessions über Redis',
            'description' => 'Laravel in OXID with fragmentcaching',
            'body' => 'Elasticsearch',
        ]);

        self::assertSame(
            $isFound ? [1] : [],
            $this->postSearchService->filterMatching(app(Collection::class, ['items' => [$post]]), $term)->modelKeys(),
        );
    }

    public function testFilterMatchingKeepsTheOrderOfThePosts(): void
    {
        $posts = app(Collection::class, ['items' => [
            Post::factory()->make(['id' => 3, 'title' => 'Shopware 6']),
            Post::factory()->make(['id' => 2, 'title' => 'Magento', 'description' => 'No', 'body' => 'No']),
            Post::factory()->make(['id' => 1, 'title' => 'Shopware 5']),
        ]]);

        self::assertSame([3, 1], $this->postSearchService->filterMatching($posts, 'shopware')->modelKeys());
    }
}
