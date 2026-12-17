<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Exception\CommonMarkException;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\Embed\EmbedExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;
use Tempest\Highlight\CommonMark\HighlightExtension;

/**
 * Renders the Markdown body of a post to HTML.
 *
 * GitHub flavoured Markdown, anchored headings, highlighted code (or the host's `FencedCodeRenderer` for
 * its label), lazily loaded images, footnotes, YouTube embeds from a bare URL on a line of its own,
 * `rel="noopener"` on external links and, on request, a table of contents.
 *
 * The posts are written by the author and live in the repository, so their inline HTML is kept.
 */
class MarkdownRenderer
{
    private const array CONFIG = [
        'allow_unsafe_links' => false,
        'embed' => [
            'allowed_domains' => ['youtube.com', 'www.youtube.com', 'youtu.be'],
            'fallback' => 'link',
        ],
        'external_link' => [
            'html_class' => '',
            'nofollow' => '',
            'noopener' => 'external',
            'noreferrer' => '',
            'open_in_new_window' => false,
        ],
        'heading_permalink' => [
            'apply_id_to_heading' => true,
            'aria_hidden' => true,
            'fragment_prefix' => '',
            'html_class' => 'heading-link',
            'id_prefix' => '',
            'insert' => 'after',
            'max_heading_level' => 6,
            'min_heading_level' => self::MIN_HEADING_LEVEL,
            'symbol' => '#',
            'title' => 'Link to this section',
        ],
        'html_input' => 'allow',
        'table_of_contents' => [
            'html_class' => 'table-of-contents',
            'max_heading_level' => 3,
            'min_heading_level' => self::MIN_HEADING_LEVEL,
            'normalize' => 'relative',
            'placeholder' => self::TABLE_OF_CONTENTS_PLACEHOLDER,
            'position' => 'placeholder',
        ],
    ];

    /**
     * The first heading level that is anchored and listed in the table of contents; `#` is the post title.
     */
    /**
     * Above the highlighter (10), which renders every fenced code block; equal priorities keep the tag order.
     */
    private const int FENCED_CODE_RENDERER_PRIORITY = 100;

    private const int MIN_HEADING_LEVEL = 2;

    private const string TABLE_OF_CONTENTS_PLACEHOLDER = '[TOC]';

    /**
     * The converter, built on first use.
     */
    private ?MarkdownConverter $converter = null;

    /**
     * Adds the host's tagged `FencedCodeRenderer`s, in the order they were tagged.
     *
     * @param Environment $environment
     *
     * @throws InvalidTaggedServiceException When a tagged service is no `FencedCodeRenderer`.
     *
     * @return void
     */
    private function addFencedCodeRenderers(Environment $environment): void
    {
        foreach (app()->tagged(FencedCodeRenderer::TAG) as $renderer) {
            if (!($renderer instanceof FencedCodeRenderer)) {
                throw InvalidTaggedServiceException::forTag(
                    FencedCodeRenderer::TAG,
                    get_debug_type($renderer),
                    FencedCodeRenderer::class,
                );
            }

            $environment->addRenderer(FencedCode::class, $renderer, self::FENCED_CODE_RENDERER_PRIORITY);
        }
    }

    /**
     * Lets the browser load the images lazily and, for an image in `public/`, reserve its space.
     *
     * @param DocumentParsedEvent $event
     *
     * @return void
     */
    private function addImageAttributes(DocumentParsedEvent $event): void
    {
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Image) {
                $node->data->set('attributes/loading', 'lazy');
                $node->data->set('attributes/decoding', 'async');

                foreach ($this->getLocalImageSize($node->getUrl()) as $attribute => $pixels) {
                    $node->data->set("attributes/{$attribute}", (string) $pixels);
                }
            }
        }
    }

    /**
     * Returns the CommonMark configuration: the constant one plus the embed adapter and the internal hosts.
     *
     * The hosts are `b4cms.internal_hosts` and the host of `app.url`.
     *
     * @return array<string, mixed>
     */
    private function getConfiguration(): array
    {
        $configuration = self::CONFIG;
        $configuration['embed']['adapter'] = app(YouTubeEmbedAdapter::class);
        $configuration['external_link']['internal_hosts'] = [
            ...config()->array('b4cms.internal_hosts'),
            (string) parse_url(config()->string('app.url'), PHP_URL_HOST),
        ];

        return $configuration;
    }

    /**
     * Returns the converter, building it on first use.
     *
     * @return MarkdownConverter
     */
    private function getConverter(): MarkdownConverter
    {
        if (!($this->converter instanceof MarkdownConverter)) {
            $environment = app(Environment::class, ['config' => $this->getConfiguration()]);
            $environment->addExtension(app(CommonMarkCoreExtension::class));
            $environment->addExtension(app(GithubFlavoredMarkdownExtension::class));
            $environment->addExtension(app(HeadingPermalinkExtension::class));
            $environment->addExtension(app(HighlightExtension::class));
            $environment->addExtension(app(FootnoteExtension::class));
            $environment->addExtension(app(ExternalLinkExtension::class));
            $environment->addExtension(app(TableOfContentsExtension::class));
            $environment->addExtension(app(EmbedExtension::class));
            $environment->addEventListener(DocumentParsedEvent::class, $this->addImageAttributes(...));
            $this->addFencedCodeRenderers($environment);

            $this->converter = app(MarkdownConverter::class, ['environment' => $environment]);
        }

        return $this->converter;
    }

    /**
     * Returns the size of an image served from `public/` by its root-relative URL; nothing for other URLs.
     *
     * @param string $url
     *
     * @return array{width?: int, height?: int}
     */
    private function getLocalImageSize(string $url): array
    {
        $path = public_path($url);
        $isLocal = str_starts_with($url, '/') && !str_starts_with($url, '//') && is_file($path);
        $size = $isLocal ? getimagesize($path) : false;

        return $size === false ? [] : ['width' => $size[0], 'height' => $size[1]];
    }

    /**
     * Renders Markdown to HTML, optionally with a table of contents of its `##` and `###` headings on top.
     *
     * @param string $markdown
     * @param bool $withTableOfContents
     *
     * @throws CommonMarkException If the Markdown cannot be rendered.
     * @throws InvalidTaggedServiceException When a service tagged `FencedCodeRenderer::TAG` is no `FencedCodeRenderer`.
     *
     * @return string
     */
    public function render(string $markdown, bool $withTableOfContents = false): string
    {
        $markdown = $withTableOfContents ? self::TABLE_OF_CONTENTS_PLACEHOLDER . "\n\n" . $markdown : $markdown;

        return $this->getConverter()->convert($markdown)->getContent();
    }
}
