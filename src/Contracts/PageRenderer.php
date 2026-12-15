<?php

declare(strict_types=1);

namespace b4CMS\Contracts;

use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns a page of the blog into the host's response: a Blade view, an Inertia page, JSON, ...
 *
 * The page keys are `home`, `posts.index`, `tags.index`, `tags.show`, `archives`, `search`, `posts.show` and
 * `pages.show`. The data are keyed by name and hold the domain objects the page shows (models, paginators,
 * collections, scalars), as the package's controllers hand them over. An invalid search renders `search` with an
 * `error` and answers it with status 422.
 */
interface PageRenderer
{
    /**
     * Answers the page with its data.
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @param string $page One of the page keys.
     * @param array $data The data of the page, keyed by name.
     *
     * @return Response|Responsable
     */
    public function render(string $page, array $data): Response|Responsable;
}
