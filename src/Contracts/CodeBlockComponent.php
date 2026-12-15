<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

/**
 * Marks a Blade component (`Illuminate\View\Component`) that shows the fenced code blocks of one label.
 *
 * It shows them in place of their highlighted code, e.g. ```` ```mermaid ````. `b4cms.code_blocks` maps the label to
 * the component. The container builds it with the lines between the fences as its constructor argument
 * `string $code`, so it may inject anything else; its output is stored as it is, unescaped. It renders on the import,
 * after every imported post and page is saved, so it may read them, but not their HTML: that is what is being
 * rendered.
 */
interface CodeBlockComponent
{
}
