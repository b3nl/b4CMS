<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\CodeBlockComponent;
use b4CMS\Repositories\PageRepository;
use Illuminate\View\Component;

/**
 * Shows the title of the page whose slug the code block holds, as a list of pages would.
 */
final class PageTitleCodeBlock extends Component implements CodeBlockComponent
{
    public function __construct(private readonly string $code, private readonly PageRepository $pageRepository)
    {
        // just promotions
    }

    public function render(): string
    {
        return '<p>' . ($this->pageRepository->findBySlug(trim($this->code))->title ?? 'none') . '</p>';
    }
}
