<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Services\MarkdownRenderer;
use b4CMS\Tests\Fakes\LoudViewFencedCodeRenderer;
use b4CMS\Tests\TestCase;

final class ViewFencedCodeRendererTest extends TestCase
{
    public function testATaggedViewRendererRendersItsBlocksThroughTheirViews(): void
    {
        app()->tag([LoudViewFencedCodeRenderer::class], FencedCodeRenderer::TAG);

        self::assertSame(
            "<p class=\"loud\">HI &lt;3</p>\n\n",
            app(MarkdownRenderer::class)->render("```loud\nhi <3\n```"),
        );
    }
}
