<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Exceptions;

use b4CMS\Exceptions\{
    ContentDirectoryNotFoundException,
    ContentScaffoldException,
    ImportException,
    InvalidContentException,
    InvalidRendererException,
    InvalidTaggedServiceException,
    InvalidViewNameException,
    MissingContentRouteException,
    PageOutOfRangeException,
    UnknownRouteKeyException,
    UnknownViewKeyException,
};
use b4CMS\Tests\TestCase;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ExceptionMessagesTest extends TestCase
{
    public function testContentDirectoryNotFoundException(): void
    {
        $exception = ContentDirectoryNotFoundException::forDirectory('/content');

        self::assertInstanceOf(ImportException::class, $exception);
        self::assertSame('The content directory [/content] does not exist.', $exception->getMessage());
    }

    public function testContentScaffoldExceptionMessages(): void
    {
        self::assertInstanceOf(RuntimeException::class, ContentScaffoldException::forExistingFile('/blog/a.md'));
        self::assertSame(
            'The file [/blog/a.md] already exists; it is left as it is.',
            ContentScaffoldException::forExistingFile('/blog/a.md')->getMessage(),
        );
        self::assertSame(
            'The title [🧠✨] has no letter or digit left for the file name.',
            ContentScaffoldException::forTitleWithoutSlug('🧠✨')->getMessage(),
        );
    }

    public function testInvalidContentExceptionMessages(): void
    {
        self::assertInstanceOf(ImportException::class, InvalidContentException::forMissingFrontMatter('a.md'));
        self::assertInstanceOf(RuntimeException::class, app(ImportException::class));
        self::assertSame(
            'The file [a.md] needs [title] in its front matter as a string.',
            InvalidContentException::forInvalidField('a.md', 'title', 'a string')->getMessage(),
        );
        self::assertSame(
            'The file [a.md] has no front matter block (--- … ---) at its start.',
            InvalidContentException::forMissingFrontMatter('a.md')->getMessage(),
        );
        self::assertSame(
            'The files [a.md] and [b.md] share the slug [same].',
            InvalidContentException::forDuplicateSlug('same', 'b.md', 'a.md')->getMessage(),
        );
        self::assertSame(
            'The slug [tags] of [tags.md] is reserved for a fixed route of the site.',
            InvalidContentException::forReservedSlug('tags', 'tags.md')->getMessage(),
        );
        self::assertSame(
            'The file [a.md] needs both [expandedPage] and [expandedPageLabel] in its front matter, or neither.',
            InvalidContentException::forIncompleteExpandedPage('a.md')->getMessage(),
        );
        self::assertSame(
            'The expanded page [about] of [a.md] is no page that is served: none, a draft or an embedded one.',
            InvalidContentException::forUnknownExpandedPage('about', 'a.md')->getMessage(),
        );
        self::assertSame(
            'The front matter of the file [a.md] is no valid YAML mapping: broken',
            InvalidContentException::forUnreadableFrontMatter('a.md', 'broken')->getMessage(),
        );
    }

    public function testInvalidRendererException(): void
    {
        $exception = InvalidRendererException::forClass('stdClass');

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame(
            'b4cms.renderer must name a b4CMS\\Contracts\\PageRenderer, "stdClass" given',
            $exception->getMessage(),
        );
    }

    public function testInvalidTaggedServiceException(): void
    {
        $exception = InvalidTaggedServiceException::forTag('b4cms.tag', 'App\\Renderer', 'b4CMS\\Contracts\\Renderer');

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame(
            'App\\Renderer is tagged b4cms.tag but does not implement b4CMS\\Contracts\\Renderer',
            $exception->getMessage(),
        );
    }

    public function testInvalidViewNameException(): void
    {
        $exception = InvalidViewNameException::forKey('home');

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame(
            'The override of the b4CMS view key "home" in b4cms.views must be a view name',
            $exception->getMessage(),
        );
    }

    public function testMissingContentRouteExceptionMessages(): void
    {
        self::assertInstanceOf(LogicException::class, MissingContentRouteException::forPosts('a', 'b'));
        self::assertSame(
            'No route [a] or [b] serves the posts; register one with ContentRoutes::contents() or '
            . 'ContentRoutes::postPages().',
            MissingContentRouteException::forPosts('a', 'b')->getMessage(),
        );
        self::assertSame(
            'No route [a] or [b] serves the pages; register one with ContentRoutes::contents() or '
            . 'ContentRoutes::pages().',
            MissingContentRouteException::forPages('a', 'b')->getMessage(),
        );
    }

    public function testPageOutOfRangeExceptionIsANotFoundException(): void
    {
        $exception = PageOutOfRangeException::forPage(3, 2);

        self::assertInstanceOf(NotFoundHttpException::class, $exception);
        self::assertSame(404, $exception->getStatusCode());
        self::assertSame('The page [3] does not exist, the last page is [2].', $exception->getMessage());
    }

    public function testUnknownRouteKeyException(): void
    {
        $exception = UnknownRouteKeyException::forKey('post', ['home', 'tags']);

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame('b4CMS has no route key "post"; the keys are: home, tags', $exception->getMessage());
    }

    public function testUnknownViewKeyException(): void
    {
        $exception = UnknownViewKeyException::forKey('post.show', ['home', 'search']);

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame('b4CMS has no view key "post.show"; the keys are: home, search', $exception->getMessage());
    }
}
