<?php

declare(strict_types=1);

namespace b4CMS\Events;

/**
 * An import of the posts and pages ended, successfully or not; the content in the database may have changed.
 *
 * It carries no result: a failed import has none, and a host listens to empty what it built from the old content.
 */
final readonly class ContentImported
{
}
