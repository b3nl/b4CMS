<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\{ChildNodeRendererInterface, NodeRendererInterface};
use Stringable;

/**
 * Hands a fenced code block to the host's `FencedCodeRenderer`s of its label, in the order they were tagged.
 *
 * The first one that returns HTML renders the block. When none does, or the label has none, it returns null, so
 * CommonMark goes on to the next renderer (the highlighter).
 */
final readonly class CodeBlockNodeRenderer implements NodeRendererInterface
{
    /**
     * The tagged renderers, grouped by their labels.
     *
     * @var array<string, list<FencedCodeRenderer>>
     */
    private array $renderers;

    /**
     * Groups the services tagged `FencedCodeRenderer::TAG` by their labels.
     *
     * @param Container $container
     *
     * @throws InvalidTaggedServiceException When a tagged service is no `FencedCodeRenderer`.
     */
    public function __construct(Container $container)
    {
        $renderers = [];

        foreach ($container->tagged(FencedCodeRenderer::TAG) as $renderer) {
            if (!($renderer instanceof FencedCodeRenderer)) {
                throw InvalidTaggedServiceException::forTag(
                    FencedCodeRenderer::TAG,
                    get_debug_type($renderer),
                    FencedCodeRenderer::class,
                );
            }

            $renderers[$renderer->getLabel()][] = $renderer;
        }

        $this->renderers = $renderers;
    }

    /**
     * Renders the block with the first renderer of its label that returns HTML; null leaves it to the next renderer.
     *
     * @throws InvalidArgumentException When the node is no fenced code block.
     *
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     *
     * @return Stringable|string|null
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): Stringable|string|null
    {
        if (!($node instanceof FencedCode)) {
            throw new InvalidArgumentException(
                'Only a fenced code block is rendered here, ' . $node::class . ' given.',
            );
        }

        $html = null;

        foreach ($this->renderers[$node->getInfoWords()[0] ?? ''] ?? [] as $renderer) {
            $html ??= $renderer->render($node, $childRenderer);
        }

        return $html;
    }
}
