<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Rendering;

use b4CMS\Rendering\AbstractFencedCodeRenderer;
use b4CMS\Tests\Fakes\ShoutingFencedCodeRenderer;
use b4CMS\Tests\TestCase;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

final class AbstractFencedCodeRendererTest extends TestCase
{
    private function makeBlock(string $info, string $code): FencedCode
    {
        $block = new FencedCode(3, '`', 0);
        $block->setInfo($info);
        $block->setLiteral($code);

        return $block;
    }

    /**
     * Info strings whose first word is not the renderer's label.
     *
     * @return array<string, array{string}>
     */
    public static function provideOtherInfos(): array
    {
        return [
            'no info' => [''],
            'another label' => ['php'],
            'the label as a later word' => ['php shout'],
            'the label with a suffix' => ['shouting'],
        ];
    }

    private function render(FencedCode|Paragraph $node): ?string
    {
        $html = app(ShoutingFencedCodeRenderer::class)->render(
            $node,
            self::createStub(ChildNodeRendererInterface::class),
        );

        return $html === null ? null : (string) $html;
    }

    #[DataProvider('provideOtherInfos')]
    public function testABlockOfAnotherLabelIsLeftToTheNextRenderer(string $info): void
    {
        self::assertNull($this->render($this->makeBlock($info, "hi\n")));
    }

    public function testABlockOfTheLabelIsRendered(): void
    {
        self::assertSame('<p class="shout">HI</p>', $this->render($this->makeBlock('shout extra words', "hi\n")));
    }

    public function testABlockOfTheLabelTheRendererDeclinesIsLeftToTheNextRenderer(): void
    {
        self::assertNull($this->render($this->makeBlock('shout', "pass\n")));
    }

    public function testARendererMayNameItsLabelAtRuntime(): void
    {
        $renderer = new class extends AbstractFencedCodeRenderer
        {
            #[Override]
            protected function getLabel(): string
            {
                return 'run' . 'time';
            }

            protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
            {
                return 'rendered';
            }
        };

        self::assertSame('rendered', $renderer->render(
            $this->makeBlock('runtime', "hi\n"),
            self::createStub(ChildNodeRendererInterface::class),
        ));
    }

    public function testARendererWithoutALabelLeavesEveryBlockToTheNextRenderer(): void
    {
        $renderer = new class extends AbstractFencedCodeRenderer
        {
            protected function renderBlock(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
            {
                return 'rendered';
            }
        };

        self::assertNull($renderer->render(
            $this->makeBlock('', "hi\n"),
            self::createStub(ChildNodeRendererInterface::class),
        ));
    }

    public function testAnotherNodeIsLeftToTheNextRenderer(): void
    {
        self::assertNull($this->render(new Paragraph()));
    }
}
