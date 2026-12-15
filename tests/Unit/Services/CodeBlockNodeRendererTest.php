<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Services;

use b4CMS\Contracts\CodeBlockComponent;
use b4CMS\Exceptions\InvalidConfiguredClassException;
use b4CMS\Services\CodeBlockNodeRenderer;
use b4CMS\Tests\Fakes\{ComponentlessCodeBlock, ShoutingCodeBlock, UnmarkedComponent};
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
     * Values of a code block label that name no code block component.
     *
     * @return array<string, array{mixed}>
     */
    public static function provideInvalidComponents(): array
    {
        return [
            'a class of another kind' => [stdClass::class],
            'a Blade component without the interface' => [UnmarkedComponent::class],
            'the interface without a Blade component' => [ComponentlessCodeBlock::class],
            'no class name' => [true],
        ];
    }

    /**
     * Info strings whose first word is no mapped label, and the HTML of the next renderer for their block.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideUnmappedInfos(): array
    {
        return [
            'no info' => ['', "<pre><code>shout\n</code></pre>\n"],
            'another label' => ['php', "<pre><code class=\"language-php\">shout\n</code></pre>\n"],
            'the label as a later word' => ['php shout', "<pre><code class=\"language-php\">shout\n</code></pre>\n"],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['b4cms.code_blocks' => ['shout' => ShoutingCodeBlock::class]]);
    }

    public function testABlockOfAMappedLabelIsItsComponentBuiltWithTheCode(): void
    {
        self::assertSame(
            "<p>Before</p>\n<p class=\"shout\">HELLO\nWORLD <3</p>\n<p>After</p>\n",
            $this->convert("Before\n\n```shout extra words\nhello\nworld <3\n```\n\nAfter"),
        );
    }

    #[DataProvider('provideUnmappedInfos')]
    public function testABlockOfNoMappedLabelIsLeftToTheNextRenderer(string $info, string $html): void
    {
        self::assertSame($html, $this->convert("```{$info}\nshout\n```"));
    }

    #[DataProvider('provideInvalidComponents')]
    public function testALabelMappedToNoCodeBlockComponentThrows(mixed $class): void
    {
        config(['b4cms.code_blocks' => ['shout' => $class]]);

        $this->expectExceptionObject(InvalidConfiguredClassException::forKey(
            'b4cms.code_blocks.shout',
            'Blade component implementing ' . CodeBlockComponent::class,
        ));

        $this->convert("```shout\nhi\n```");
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
}
