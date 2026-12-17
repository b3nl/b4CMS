<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Rendering\AbstractFencedCodeRenderer;
use b4CMS\Repositories\PageRepository;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use Override;

/**
 * Renders a `title` block as the title of the page whose slug it holds, as a list of pages would.
 */
final class PageTitleFencedCodeRenderer extends AbstractFencedCodeRenderer
{
    #[Override]
    protected ?string $label = 'title';

    public function __construct(private readonly PageRepository $pageRepository)
    {
        // just promotions
    }

    protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
    {
        return '<p>' . ($this->pageRepository->findBySlug(trim($node->getLiteral()))->title ?? 'none') . '</p>';
    }
}
