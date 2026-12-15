<?php

declare(strict_types=1);

namespace b4CMS\Services;

use b4CMS\Contracts\CodeBlockComponent;
use b4CMS\Exceptions\InvalidConfiguredClassException;
use Illuminate\Contracts\Container\Container;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Component;
use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\{ChildNodeRendererInterface, NodeRendererInterface};

/**
 * Renders a fenced code block as the Blade component `b4cms.code_blocks` maps its label to.
 *
 * A block of another label, or without one, is left to the next renderer (the highlighter): CommonMark goes on when a
 * renderer returns null.
 */
final readonly class CodeBlockNodeRenderer implements NodeRendererInterface
{
    public function __construct(private Container $container)
    {
        // just promotions
    }

    /**
     * Returns the component mapped to the label, built with the code, or null when none is mapped.
     *
     * @throws InvalidConfiguredClassException When the mapped class is no `CodeBlockComponent` Blade component.
     *
     * @param string $label
     * @param string $code
     *
     * @return Component|null
     */
    private function getComponent(string $label, string $code): ?Component
    {
        $class = config()->array('b4cms.code_blocks')[$label] ?? null;
        $component = is_string($class) ? $this->container->make($class, ['code' => $code]) : null;

        if ($class !== null && (!($component instanceof Component) || !($component instanceof CodeBlockComponent))) {
            throw InvalidConfiguredClassException::forKey(
                "b4cms.code_blocks.{$label}",
                'Blade component implementing ' . CodeBlockComponent::class,
            );
        }

        return $component instanceof Component ? $component : null;
    }

    /**
     * Renders the block as the component of its label, or returns null to leave it to the next renderer.
     *
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     *
     * @throws InvalidArgumentException When the node is no fenced code block.
     * @throws InvalidConfiguredClassException When the label is mapped to no `CodeBlockComponent` Blade component.
     *
     * @return string|null
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        if (!($node instanceof FencedCode)) {
            throw new InvalidArgumentException(
                'Only a fenced code block is rendered here, ' . $node::class . ' given.',
            );
        }

        $component = $this->getComponent($node->getInfoWords()[0] ?? '', $node->getLiteral());

        return $component instanceof Component ? BladeCompiler::renderComponent($component) : null;
    }
}
