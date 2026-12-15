<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A list page beyond the last one was requested; it renders as 404.
 */
class PageOutOfRangeException extends NotFoundHttpException
{
    /**
     * Creates the exception for the requested and the last page.
     *
     * @param int $page
     * @param int $lastPage
     *
     * @return self
     */
    public static function forPage(int $page, int $lastPage): self
    {
        return new self("The page [{$page}] does not exist, the last page is [{$lastPage}].");
    }
}
