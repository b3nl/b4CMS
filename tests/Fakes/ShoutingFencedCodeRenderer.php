<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Rendering\AbstractFencedCodeRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `shout` block as its code in capitals; a block of only `pass` it leaves to the next renderer.
 */
final class ShoutingFencedCodeRenderer extends AbstractFencedCodeRenderer
{
    protected function getLabel(): string
    {
        return 'shout';
    }

    protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        $code = trim($node->getLiteral());

        return $code === 'pass' ? null : '<p class="shout">' . strtoupper($code) . '</p>';
    }
}
