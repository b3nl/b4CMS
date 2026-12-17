<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * A CommonMark renderer of the host for fenced code blocks (```` ```mermaid ````), in place of their highlighted code.
 *
 * A host tags the service with `TAG`; b4CMS adds every tagged renderer to its CommonMark environment for `FencedCode`,
 * before the highlighter, in the order they were tagged. CommonMark asks it for every fenced code block: `render()`
 * returns the HTML of a block it renders and null for any other, which goes on to the next renderer and finally to
 * the highlighter. `b4CMS\Rendering\AbstractFencedCodeRenderer` makes that check by label.
 *
 * It renders on the import, after every imported post and page is saved, so it may read them, but not their HTML:
 * that is what is being rendered. Its HTML is stored as it is, unescaped.
 */
interface FencedCodeRenderer extends NodeRendererInterface
{
    public const string TAG = 'b4cms.fenced_code_renderers';
}
