<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Exceptions\InvalidRendererException;
use Illuminate\Contracts\Container\Container;

/**
 * Resolves the page renderer `b4cms.renderer` names, a new one per call, as the container binds it.
 */
final readonly class PageRendererResolver
{
    public function __construct(private Container $container)
    {
        // just promotions
    }

    /**
     * Resolves the configured page renderer from the container.
     *
     * @throws InvalidRendererException When the configured class is no `PageRenderer`.
     *
     * @return PageRenderer
     */
    public function resolve(): PageRenderer
    {
        $class = config()->string('b4cms.renderer');
        $renderer = $this->container->make($class);

        if (!($renderer instanceof PageRenderer)) {
            throw InvalidRendererException::forClass($class);
        }

        return $renderer;
    }
}
