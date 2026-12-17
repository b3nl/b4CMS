<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FencedCodeRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `shout` block too, as its code in lower case, to show which of two renderers of a label wins.
 */
final class WhisperingFencedCodeRenderer implements FencedCodeRenderer
{
    public function getLabel(): string
    {
        return 'shout';
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $code = $node instanceof FencedCode ? trim($node->getLiteral()) : '';

        return '<p class="whisper">' . strtolower($code) . '</p>';
    }
}
