<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\PageRenderer;
use Illuminate\Http\Response;

/**
 * A renderer that records the last page it was asked for and answers with the page key alone.
 */
final class FakePageRenderer implements PageRenderer
{
    /**
     * The data of the last rendered page, keyed by name.
     *
     * @var array<string, mixed>
     */
    private array $data = [];

    private ?string $page = null;

    /**
     * Returns the data of the last rendered page.
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    public function getPage(): ?string
    {
        return $this->page;
    }

    public function render(string $page, array $data): Response
    {
        $this->page = $page;
        $this->data = $data;

        return new Response($page);
    }
}
