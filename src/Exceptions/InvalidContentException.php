<?php

declare(strict_types=1);

namespace b4CMS\Exceptions;

class InvalidContentException extends ImportException
{
    public static function forDuplicateSlug(string $slug, string $fileName, string $otherFileName): self
    {
        return new self("The files [{$otherFileName}] and [{$fileName}] share the slug [{$slug}].");
    }

    public static function forIncompleteExpandedPage(string $fileName): self
    {
        return new self(
            "The file [{$fileName}] needs both [expandedPage] and [expandedPageLabel] in its front matter, or neither.",
        );
    }

    public static function forInvalidField(string $fileName, string $field, string $expectation): self
    {
        return new self("The file [{$fileName}] needs [{$field}] in its front matter as {$expectation}.");
    }

    public static function forMissingFrontMatter(string $fileName): self
    {
        return new self("The file [{$fileName}] has no front matter block (--- … ---) at its start.");
    }

    public static function forReservedSlug(string $slug, string $fileName): self
    {
        return new self("The slug [{$slug}] of [{$fileName}] is reserved for a fixed route of the site.");
    }

    public static function forUnknownExpandedPage(string $slug, string $fileName): self
    {
        return new self(
            "The expanded page [{$slug}] of [{$fileName}] is no page that is served: none, a draft or an embedded one.",
        );
    }

    public static function forUnreadableFrontMatter(string $fileName, string $reason): self
    {
        return new self("The front matter of the file [{$fileName}] is no valid YAML mapping: {$reason}");
    }
}
