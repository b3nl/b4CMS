<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Renders the fenced code blocks of one label (```` ```mermaid ````) in place of their highlighted code.
 *
 * A host registers it by tagging the service with `TAG`. `render()` is CommonMark's: it gets the block's
 * `FencedCode` node and returns its HTML, or null to leave the block to the next renderer of its label and finally
 * to the highlighter. The renderers of a label are asked in the order they were tagged.
 *
 * It renders on the import, after every imported post and page is saved, so it may read them, but not their HTML:
 * that is what is being rendered. Its HTML is stored as it is, unescaped.
 */
interface FencedCodeRenderer extends NodeRendererInterface
{
    public const string TAG = 'b4cms.fenced_code_renderers';

    /**
     * Returns the label of the blocks it renders: the first word after the opening fence.
     *
     * @return string
     */
    public function getLabel(): string;
}
