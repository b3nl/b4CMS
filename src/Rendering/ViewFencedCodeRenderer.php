<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Contracts\FencedCodeRenderer;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A `FencedCodeRenderer` that renders its blocks through a Laravel view, e.g. a Blade template.
 *
 * A host extends it with its label and the view of a block, and tags it like any `FencedCodeRenderer`.
 */
abstract class ViewFencedCodeRenderer implements FencedCodeRenderer
{
    /**
     * Returns the view that renders the block, with its data, e.g. `view('markdown.mermaid', ['code' => …])`.
     *
     * @param FencedCode $node
     *
     * @return View
     */
    abstract protected function getView(FencedCode $node): View;

    /**
     * Renders the block through its view.
     *
     * @throws InvalidArgumentException When the node is no fenced code block.
     *
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     *
     * @return string
     */
    final public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        if (!($node instanceof FencedCode)) {
            throw new InvalidArgumentException(
                'Only a fenced code block is rendered here, ' . $node::class . ' given.',
            );
        }

        return $this->getView($node)->render();
    }
}
