<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Models\{Page, Post, Tag};
use b4CMS\Services\StructuredDataService;
use b4CMS\Tests\Concerns\RegistersFixedRoutes;
use b4CMS\Tests\TestCase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Group;

final class StructuredDataServiceTest extends TestCase
{
    use RegistersFixedRoutes;

    private const string SOCIAL_IMAGE_URL = 'https://example.com/images/social.png';

    private StructuredDataService $structuredDataService;

    private function getAuthorId(): string
    {
        return route('b4cms.home') . StructuredDataService::AUTHOR_ID_FRAGMENT;
    }

    /**
     * Returns the nodes of the page graph in a script, by their type.
     *
     * @param string $script
     *
     * @return array<string, array<array-key, mixed>>
     */
    private function getGraphNodes(string $script): array
    {
        $data = $this->getScriptData($script);

        self::assertSame('https://schema.org', $data['@context']);
        self::assertIsArray($data['@graph']);

        $nodes = [];

        foreach ($data['@graph'] as $node) {
            self::assertIsArray($node);
            self::assertIsString($node['@type']);
            self::assertArrayNotHasKey($node['@type'], $nodes);
            $nodes[$node['@type']] = $node;
        }

        return $nodes;
    }

    /**
     * Asserts that the given string is exactly one JSON-LD script and returns its decoded data.
     *
     * @param string $script
     *
     * @return array<array-key, mixed>
     */
    private function getScriptData(string $script): array
    {
        $prefix = '<script type="application/ld+json">';

        self::assertStringStartsWith($prefix, $script);
        self::assertStringEndsWith('</script>', $script);
        self::assertSame(1, substr_count($script, '</script>'));

        $data = json_decode(substr($script, strlen($prefix), -strlen('</script>')), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerFixedRoutes();
        $this->structuredDataService = app(StructuredDataService::class);
    }

    public function testConstants(): void
    {
        self::assertSame('#author', StructuredDataService::AUTHOR_ID_FRAGMENT);
        self::assertSame('#website', StructuredDataService::WEBSITE_ID_FRAGMENT);
    }

    public function testGetBreadcrumbScript(): void
    {
        $currentUrl = route('b4cms.tags.show', 'php');
        app()->instance('request', Request::create($currentUrl));

        $data = $this->getScriptData($this->structuredDataService->getBreadcrumbScript([
            ['label' => 'Tags', 'url' => route('b4cms.tags.index')],
            ['label' => 'php', 'url' => null],
        ]));

        self::assertEquals([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('b4cms.home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tags', 'item' => route('b4cms.tags.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'php', 'item' => $currentUrl],
            ],
        ], $data);
        self::assertIsArray($data['itemListElement']);
        self::assertSame([1, 2, 3], array_column($data['itemListElement'], 'position'));
    }

    public function testGetPageScriptForPage(): void
    {
        $page = Page::factory()->make([
            'slug' => 'impressum',
            'published_at' => '2024-01-02 10:00:00',
            'modified_at' => '2024-03-04 10:30:00',
        ]);

        $nodes = $this->getGraphNodes($this->structuredDataService->getPageScript($page, self::SOCIAL_IMAGE_URL));

        self::assertSame(['WebSite', 'Person', 'WebPage'], array_keys($nodes));
        self::assertEquals([
            '@type' => 'WebPage',
            'name' => $page->title,
            'description' => $page->description,
            'url' => route('b4cms.contents.show', 'impressum'),
            'datePublished' => '2024-01-02T10:00:00+00:00',
            'dateModified' => '2024-03-04T10:30:00+00:00',
            'isPartOf' => ['@id' => route('b4cms.home') . StructuredDataService::WEBSITE_ID_FRAGMENT],
            'author' => ['@id' => $this->getAuthorId()],
        ], $nodes['WebPage']);
    }

    public function testGetPageScriptForPageWithoutModification(): void
    {
        $page = Page::factory()->make(['published_at' => '2024-01-02 10:00:00', 'modified_at' => null]);

        $webPage = $this->getGraphNodes(
            $this->structuredDataService->getPageScript($page, self::SOCIAL_IMAGE_URL),
        )['WebPage'];

        self::assertSame('2024-01-02T10:00:00+00:00', $webPage['dateModified']);
    }

    public function testGetPageScriptForPost(): void
    {
        $post = Post::factory()->make([
            'published_at' => '2024-01-02 10:00:00',
            'modified_at' => '2024-03-04 10:30:00',
        ]);
        $post->setRelation('tags', new Collection([
            Tag::factory()->make(['name' => 'PHP']),
            Tag::factory()->make(['name' => 'Laravel']),
        ]));
        $postUrl = route('b4cms.contents.show', $post->slug);

        $nodes = $this->getGraphNodes($this->structuredDataService->getPageScript($post, self::SOCIAL_IMAGE_URL));

        self::assertSame(['WebSite', 'Person', 'BlogPosting'], array_keys($nodes));
        self::assertEquals([
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->description,
            'url' => $postUrl,
            'mainEntityOfPage' => $postUrl,
            'image' => self::SOCIAL_IMAGE_URL,
            'datePublished' => '2024-01-02T10:00:00+00:00',
            'dateModified' => '2024-03-04T10:30:00+00:00',
            'keywords' => ['PHP', 'Laravel'],
            'author' => ['@id' => $this->getAuthorId()],
            'publisher' => ['@id' => $this->getAuthorId()],
        ], $nodes['BlogPosting']);

        $unmodified = Post::factory()->make(['modified_at' => null]);
        $unmodified->setRelation('tags', new Collection());

        $posting = $this->getGraphNodes(
            $this->structuredDataService->getPageScript($unmodified, self::SOCIAL_IMAGE_URL),
        )['BlogPosting'];

        self::assertArrayNotHasKey('dateModified', $posting);
        self::assertSame($unmodified->published_at->toIso8601String(), $posting['datePublished']);
    }

    public function testGetPageScriptWithoutPost(): void
    {
        $nodes = $this->getGraphNodes($this->structuredDataService->getPageScript(null, self::SOCIAL_IMAGE_URL));

        self::assertSame(['WebSite', 'Person'], array_keys($nodes));
        self::assertEquals([
            '@type' => 'WebSite',
            '@id' => route('b4cms.home') . StructuredDataService::WEBSITE_ID_FRAGMENT,
            'name' => config()->string('b4cms.title'),
            'url' => route('b4cms.home'),
            'description' => config()->string('b4cms.description'),
            'inLanguage' => config()->string('b4cms.locale'),
            'publisher' => ['@id' => $this->getAuthorId()],
        ], $nodes['WebSite']);
        self::assertEquals([
            '@type' => 'Person',
            '@id' => $this->getAuthorId(),
            'name' => config()->string('b4cms.author'),
            'url' => config()->string('b4cms.author_url'),
            'sameAs' => config()->string('b4cms.author_url'),
        ], $nodes['Person']);
    }

    public function testThePersonHasNoUrlWithoutAnAuthorUrl(): void
    {
        foreach ([null, ''] as $authorUrl) {
            config(['b4cms.author_url' => $authorUrl]);

            $person = $this->getGraphNodes(
                $this->structuredDataService->getPageScript(null, self::SOCIAL_IMAGE_URL),
            )['Person'];

            self::assertSame(config()->string('b4cms.author'), $person['name']);
            self::assertArrayNotHasKey('url', $person);
            self::assertArrayNotHasKey('sameAs', $person);
        }
    }

    #[Group('owasp-A05')]
    public function testTitleCannotCloseTheScriptElement(): void
    {
        $title = '</script><script>alert(1)</script>';
        $post = Post::factory()->make(['title' => $title]);
        $post->setRelation('tags', new Collection());

        $script = $this->structuredDataService->getPageScript($post, self::SOCIAL_IMAGE_URL);

        self::assertSame(1, substr_count($script, '</script>'));
        self::assertStringNotContainsString('<script>', $script);
        self::assertSame($title, $this->getGraphNodes($script)['BlogPosting']['headline']);
    }
}
