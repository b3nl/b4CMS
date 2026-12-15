<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use Illuminate\View\Component;

/**
 * A Blade component that is no `CodeBlockComponent`.
 */
final class UnmarkedComponent extends Component
{
    public function render(): string
    {
        return '<p>unmarked</p>';
    }
}
