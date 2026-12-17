<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Repositories\PageRepository;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `title` block as the title of the page whose slug it holds, as a list of pages would.
 */
final readonly class PageTitleFencedCodeRenderer implements FencedCodeRenderer
{
    public function __construct(private PageRepository $pageRepository)
    {
        // just promotions
    }

    public function getLabel(): string
    {
        return 'title';
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $slug = $node instanceof FencedCode ? trim($node->getLiteral()) : '';

        return '<p>' . ($this->pageRepository->findBySlug($slug)->title ?? 'none') . '</p>';
    }
}
