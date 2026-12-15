<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Services\SlugService;
use b4CMS\Tests\TestCase;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;

final class SlugServiceTest extends TestCase
{
    private SlugService $slugService;

    /**
     * Titles and the ASCII slugs of the file names `cms:new-post` writes for them.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideAsciiSlugs(): array
    {
        return [
            'umlaut deburred' => ['Über Shopware', 'uber-shopware'],
            'leading emoji dropped' => ['🚀 Review of X', 'review-of-x'],
            'punctuation and digits' => ["PHP 8.5: What's new?", 'php-8-5-whats-new'],
            'emoji between words leaves one hyphen' => ['Shopware 🚀 OXID', 'shopware-oxid'],
            'trailing emoji dropped' => ['Done ✨', 'done'],
            'other scripts dropped' => ['日本 Shop', 'shop'],
            'only emoji' => ['🧠✨', ''],
        ];
    }

    /**
     * File names and the slugs Astro's GitHub slugger built from them.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideFileNames(): array
    {
        return [
            'lower case' => ['2025-04-17-interfaces-on-abstracts', '2025-04-17-interfaces-on-abstracts'],
            'upper case' => ['2025-02-17-Ausgabe-vom-PHP-Magazin', '2025-02-17-ausgabe-vom-php-magazin'],
            'underscore kept' => ['2025-05-25-issue-of-php_architect', '2025-05-25-issue-of-php_architect'],
            'umlaut kept' => ['Über uns', 'über-uns'],
            'punctuation removed' => ['What? Why! (Now).', 'what-why-now'],
        ];
    }

    /**
     * The tags of the former Astro posts (plus edge cases) and their slugs as lodash's `kebabCase()` builds them.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideLodashKebabCases(): array
    {
        $cases = [];
        $slugs = (new Filesystem())->json(__DIR__ . '/../../Fixtures/lodash-kebab-case.json', JSON_THROW_ON_ERROR);

        self::assertIsArray($slugs);

        foreach ($slugs as $value => $slug) {
            self::assertIsString($slug);
            $cases["{$value} => {$slug}"] = [(string) $value, $slug];
        }

        return $cases;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->slugService = app(SlugService::class);
    }

    #[DataProvider('provideAsciiSlugs')]
    public function testGetAsciiSlug(string $value, string $expectedSlug): void
    {
        self::assertSame($expectedSlug, $this->slugService->getAsciiSlug($value));
    }

    #[DataProvider('provideLodashKebabCases')]
    public function testGetKebabSlugMatchesLodash(string $value, string $expectedSlug): void
    {
        self::assertSame($expectedSlug, $this->slugService->getKebabSlug($value));
    }

    #[DataProvider('provideFileNames')]
    public function testGetSlugForFileName(string $fileName, string $expectedSlug): void
    {
        self::assertSame($expectedSlug, $this->slugService->getSlugForFileName($fileName));
    }

    public function testGetSlugForFilePathSlugsEveryFolderAndTheFileName(): void
    {
        self::assertSame('my-post', $this->slugService->getSlugForFilePath('My Post'));
        self::assertSame('hilfe/über-uns/team', $this->slugService->getSlugForFilePath('Hilfe/Über uns/Team!'));
    }
}
