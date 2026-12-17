<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Contracts\FencedCodeRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use Stringable;

/**
 * A `FencedCodeRenderer` for the fenced code blocks of one label: the first word after the opening fence.
 *
 * A host sets the label in `$label`, e.g. `protected string $label = 'mermaid';`, which `getLabel()` returns; a host
 * that overrides `getLabel()` needs no `$label`. It leaves every other node to the next renderer, so a host only
 * renders its own blocks.
 */
abstract class AbstractFencedCodeRenderer implements FencedCodeRenderer
{
    protected string $label;

    protected function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Renders a fenced code block of the label; returns null for any other node.
     *
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     *
     * @return Stringable|string|null
     */
    final public function render(Node $node, ChildNodeRendererInterface $childRenderer): Stringable|string|null
    {
        $isOwnBlock = $node instanceof FencedCode && ($node->getInfoWords()[0] ?? '') === $this->getLabel();

        return $isOwnBlock ? $this->renderBlock($node, $childRenderer) : null;
    }

    /**
     * Renders a block of the label; null leaves it to the next renderer after all.
     *
     * @param FencedCode $node
     * @param ChildNodeRendererInterface $childRenderer
     *
     * @return Stringable|string|null
     */
    abstract protected function renderBlock(
        FencedCode $node,
        ChildNodeRendererInterface $childRenderer,
    ): Stringable|string|null;
}
