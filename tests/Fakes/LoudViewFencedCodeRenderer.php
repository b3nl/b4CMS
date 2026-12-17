<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Rendering\ViewFencedCodeRenderer;
use Illuminate\Contracts\View\{Factory, View};
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;

/**
 * Renders a `loud` block through the fixture view `code/loud.blade.php`.
 */
final class LoudViewFencedCodeRenderer extends ViewFencedCodeRenderer
{
    protected function getLabel(): string
    {
        return 'loud';
    }

    protected function getView(FencedCode $node): View
    {
        return app(Factory::class)->file(
            __DIR__ . '/../Fixtures/views/code/loud.blade.php',
            ['code' => $node->getLiteral()],
        );
    }
}
