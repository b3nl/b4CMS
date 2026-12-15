<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Models\{Page, Post, Tag};
use Spatie\SchemaOrg\{BlogPosting, Graph, Person, Schema, WebPage, WebSite};

/**
 * Describes the pages with schema.org structured data (JSON-LD, built with spatie/schema-org).
 *
 * The scripts are encoded with `JSON_HEX_TAG`, so no value can close the script element.
 */
class StructuredDataService
{
    /**
     * The fragment that, appended to the home URL, identifies the author's `Person`.
     */
    public const string AUTHOR_ID_FRAGMENT = '#author';

    /**
     * The fragment that, appended to the home URL, identifies the `WebSite`.
     */
    public const string WEBSITE_ID_FRAGMENT = '#website';

    public function __construct(private readonly ContentUrlService $contentUrlService)
    {
        // just promotions
    }

    private function getBlogPosting(Post $post, string $socialImageUrl, Person $author): BlogPosting
    {
        $postUrl = $this->contentUrlService->getPostUrl($post);
        $posting = Schema::blogPosting()
            ->headline($post->title)
            ->description($post->description)
            ->url($postUrl)
            ->mainEntityOfPage($postUrl)
            ->image($socialImageUrl)
            ->datePublished($post->published_at);

        // spatie/schema-org skips null values, so a post that was never modified has no `dateModified`.
        $posting->setProperty('dateModified', $post->modified_at);
        $posting->keywords($post->tags->map(fn (Tag $tag): string => $tag->name)->all());
        $posting->setProperty('author', $author->referenced());
        $posting->setProperty('publisher', $author->referenced());

        return $posting;
    }

    /**
     * Returns the `BreadcrumbList` script of a breadcrumb trail, starting with "Home".
     *
     * Every crumb links to its URL; the current page (a crumb without URL) to the current URL.
     *
     * @param array[] $items The crumbs after "Home", as `x-breadcrumbs` takes them; the last one is the current page.
     * @phpstan-param list<array{label: string, url: string|null}> $items
     *
     * @return string
     */
    public function getBreadcrumbScript(array $items): string
    {
        $crumbs = [['label' => 'Home', 'url' => $this->contentUrlService->getHomeUrl()], ...$items];
        $listItems = [];

        foreach ($crumbs as $index => $crumb) {
            $listItem = Schema::listItem()->position($index + 1)->name($crumb['label']);
            $listItem->setProperty('item', $crumb['url'] ?? url()->current());
            $listItems[] = $listItem;
        }

        return Schema::breadcrumbList()->itemListElement($listItems)->toScript();
    }

    /**
     * Returns the script of the page graph: the `WebSite`, its author and the shown content.
     *
     * The graph holds the `WebSite` and its author's `Person`, and the `BlogPosting` of a post or the `WebPage` of a
     * page.
     *
     * @param Page|Post|null $content The post or page the page shows, if any.
     * @param string $socialImageUrl The absolute URL of the page's social image.
     *
     * @return string
     */
    public function getPageScript(Page|Post|null $content, string $socialImageUrl): string
    {
        $homeUrl = $this->contentUrlService->getHomeUrl();
        // spatie/schema-org skips null and empty values, so an unset author URL leaves out `url` and `sameAs`.
        $authorUrl = config('b4cms.author_url');

        $person = Schema::person()->name(config()->string('b4cms.author'));
        $person->setProperty('url', $authorUrl);
        $person->setProperty('sameAs', $authorUrl);
        $person->setProperty('@id', $homeUrl . self::AUTHOR_ID_FRAGMENT);

        $graph = app(Graph::class)
            ->add($this->getWebSite($homeUrl, $person))
            ->add($person);

        if ($content instanceof Post) {
            $graph->add($this->getBlogPosting($content, $socialImageUrl, $person));
        }

        if ($content instanceof Page) {
            $graph->add($this->getWebPage($content, $homeUrl, $person));
        }

        return $graph->toScript();
    }

    private function getWebPage(Page $page, string $homeUrl, Person $author): WebPage
    {
        $webPage = Schema::webPage()
            ->name($page->title)
            ->description($page->description)
            ->url($this->contentUrlService->getPageUrl($page))
            ->datePublished($page->published_at)
            ->dateModified($page->getDisplayedAt());
        $webPage->setProperty('isPartOf', ['@id' => $homeUrl . self::WEBSITE_ID_FRAGMENT]);
        $webPage->setProperty('author', $author->referenced());

        return $webPage;
    }

    private function getWebSite(string $homeUrl, Person $publisher): WebSite
    {
        $webSite = Schema::webSite()
            ->name(config()->string('b4cms.title'))
            ->url($homeUrl)
            ->description(config()->string('b4cms.description'))
            ->inLanguage(config()->string('b4cms.locale'));
        $webSite->setProperty('@id', $homeUrl . self::WEBSITE_ID_FRAGMENT);
        $webSite->setProperty('publisher', $publisher->referenced());

        return $webSite;
    }
}
