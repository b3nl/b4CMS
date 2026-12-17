<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\FencedCodeRenderer;
use b4CMS\Exceptions\InvalidTaggedServiceException;
use b4CMS\Services\CodeBlockNodeRenderer;
use b4CMS\Tests\Fakes\{ShoutingFencedCodeRenderer, WhisperingFencedCodeRenderer};
use b4CMS\Tests\TestCase;
use InvalidArgumentException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

final class CodeBlockNodeRendererTest extends TestCase
{
    private function convert(string $markdown): string
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addRenderer(FencedCode::class, app(CodeBlockNodeRenderer::class), PHP_INT_MAX);

        return (new MarkdownConverter($environment))->convert($markdown)->getContent();
    }

    /**
     * Info strings whose first word is no tagged label, and the HTML of the next renderer for their block.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideUntaggedInfos(): array
    {
        return [
            'no info' => ['', "<pre><code>shout\n</code></pre>\n"],
            'another label' => ['php', "<pre><code class=\"language-php\">shout\n</code></pre>\n"],
            'the label as a later word' => ['php shout', "<pre><code class=\"language-php\">shout\n</code></pre>\n"],
        ];
    }

    public function testABlockIsLeftToTheNextRendererWhenEveryRendererOfItsLabelReturnsNull(): void
    {
        app()->tag([ShoutingFencedCodeRenderer::class], FencedCodeRenderer::TAG);

        self::assertSame(
            "<pre><code class=\"language-shout\">pass\n</code></pre>\n",
            $this->convert("```shout\npass\n```"),
        );
    }

    public function testABlockOfATaggedLabelIsRenderedByItsRenderer(): void
    {
        app()->tag([ShoutingFencedCodeRenderer::class], FencedCodeRenderer::TAG);

        self::assertSame(
            "<p>Before</p>\n<p class=\"shout\">HELLO\nWORLD</p>\n<p>After</p>\n",
            $this->convert("Before\n\n```shout extra words\nhello\nworld\n```\n\nAfter"),
        );
    }

    #[DataProvider('provideUntaggedInfos')]
    public function testABlockOfNoTaggedLabelIsLeftToTheNextRenderer(string $info, string $html): void
    {
        app()->tag([ShoutingFencedCodeRenderer::class], FencedCodeRenderer::TAG);

        self::assertSame($html, $this->convert("```{$info}\nshout\n```"));
    }

    public function testATaggedServiceOfAnotherKindThrows(): void
    {
        app()->tag([stdClass::class], FencedCodeRenderer::TAG);

        $this->expectExceptionObject(InvalidTaggedServiceException::forTag(
            FencedCodeRenderer::TAG,
            stdClass::class,
            FencedCodeRenderer::class,
        ));

        app(CodeBlockNodeRenderer::class);
    }

    public function testOnlyFencedCodeIsRendered(): void
    {
        $this->expectExceptionObject(
            new InvalidArgumentException('Only a fenced code block is rendered here, ' . Paragraph::class . ' given.'),
        );

        app(CodeBlockNodeRenderer::class)->render(
            new Paragraph(),
            self::createStub(ChildNodeRendererInterface::class),
        );
    }

    public function testTheFirstRendererOfALabelThatReturnsHtmlRendersTheBlock(): void
    {
        app()->tag(
            [ShoutingFencedCodeRenderer::class, WhisperingFencedCodeRenderer::class],
            FencedCodeRenderer::TAG,
        );

        self::assertSame(
            "<p class=\"shout\">HI</p>\n<p class=\"whisper\">pass</p>\n",
            $this->convert("```shout\nHi\n```\n\n```shout\npass\n```"),
        );
    }
}
