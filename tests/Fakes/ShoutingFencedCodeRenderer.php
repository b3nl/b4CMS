<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\FencedCodeRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders a `shout` block as its code in capitals; a block of only `pass` it leaves to the next renderer.
 */
final class ShoutingFencedCodeRenderer implements FencedCodeRenderer
{
    public function getLabel(): string
    {
        return 'shout';
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        $code = $node instanceof FencedCode ? trim($node->getLiteral()) : '';

        return $code === 'pass' ? null : '<p class="shout">' . strtoupper($code) . '</p>';
    }
}
