<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Rendering\AbstractFencedCodeRenderer;
use b4CMS\Repositories\PageRepository;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `title` block as the title of the page whose slug it holds, as a list of pages would.
 */
final class PageTitleFencedCodeRenderer extends AbstractFencedCodeRenderer
{
    public function __construct(private readonly PageRepository $pageRepository)
    {
        // just promotions
    }

    protected function getLabel(): string
    {
        return 'title';
    }

    protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
    {
        return '<p>' . ($this->pageRepository->findBySlug(trim($node->getLiteral()))->title ?? 'none') . '</p>';
    }
}
