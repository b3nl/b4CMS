<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use LogicException;

/**
 * The host registered no route that serves a post or a page, so no URL to it can be built.
 */
class MissingContentRouteException extends LogicException
{
    public static function forPages(string $combinedName, string $pageName): self
    {
        return new self(
            "No route [{$combinedName}] or [{$pageName}] serves the pages; register one with "
            . 'ContentRoutes::contents() or ContentRoutes::pages().',
        );
    }

    public static function forPosts(string $combinedName, string $postName): self
    {
        return new self(
            "No route [{$combinedName}] or [{$postName}] serves the posts; register one with "
            . 'ContentRoutes::contents() or ContentRoutes::postPages().',
        );
    }
}
