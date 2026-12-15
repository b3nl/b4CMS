<?php

declare(strict_types=1);

namespace b4CMS\Enums;

/**
 * The kinds of Markdown content that share the `contents` table.
 */
enum ContentType: string
{
    case PAGE = 'page';
    case POST = 'post';

    public function getPluralName(): string
    {
        return "{$this->value}s";
    }

    /**
     * Qualifies a file name with its content type, so a message tells `posts/about.md` from `pages/about.md`.
     *
     * @param string $fileName
     *
     * @return string
     */
    public function getQualifiedFileName(string $fileName): string
    {
        return "{$this->getPluralName()}/{$fileName}";
    }

    /**
     * Is the content read from the sub-folders of its directory too?
     *
     * A page's folders become its URL (`help/blog.md` is `/help/blog`); posts keep the flat URLs of the former Astro
     * blog.
     *
     * @return bool
     */
    public function isNestable(): bool
    {
        return $this === self::PAGE;
    }
}
