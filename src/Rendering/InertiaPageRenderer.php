<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Contracts\PageRenderer;
use Inertia\{Response, ResponseFactory};

/**
 * Renders a page as the Inertia page `b4cms.inertia_component_prefix` + the page key with its dots as slashes
 * (`pages.show` → `b4cms/pages/show`), with the data as `PageDataSerializer`'s plain arrays.
 *
 * It needs inertiajs/inertia-laravel, which b4CMS only suggests; a host selects it with `b4cms.renderer`.
 */
final readonly class InertiaPageRenderer implements PageRenderer
{
    public function __construct(private ResponseFactory $inertia, private PageDataSerializer $serializer)
    {
        // just promotions
    }

    private function getComponentName(string $page): string
    {
        return config()->string('b4cms.inertia_component_prefix') . str_replace('.', '/', $page);
    }

    public function render(string $page, array $data): Response
    {
        return $this->inertia->render($this->getComponentName($page), $this->serializer->toArray($data));
    }
}
