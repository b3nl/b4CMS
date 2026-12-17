<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use Illuminate\Contracts\View\View;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A `FencedCodeRenderer` that renders the blocks of its label through a Laravel view, e.g. a Blade template.
 *
 * A host extends it with its label and the view of a block, and tags it like any `FencedCodeRenderer`.
 */
abstract class ViewFencedCodeRenderer extends AbstractFencedCodeRenderer
{
    /**
     * Returns the view that renders the block, with its data, e.g. `view('markdown.mermaid', ['code' => …])`.
     *
     * @param FencedCode $node
     *
     * @return View
     */
    abstract protected function getView(FencedCode $node): View;

    final protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
    {
        return $this->getView($node)->render();
    }
}
