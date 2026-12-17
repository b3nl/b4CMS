<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Rendering\AbstractFencedCodeRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `shout` block too, as its code in lower case, to show which of two renderers of a label wins.
 */
final class WhisperingFencedCodeRenderer extends AbstractFencedCodeRenderer
{
    protected function getLabel(): string
    {
        return 'shout';
    }

    protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
    {
        return '<p class="whisper">' . strtolower(trim($node->getLiteral())) . '</p>';
    }
}
