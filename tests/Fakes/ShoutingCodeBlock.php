<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\CodeBlockComponent;
use Illuminate\View\Component;

/**
 * Shows a code block as its code in capitals.
 */
final class ShoutingCodeBlock extends Component implements CodeBlockComponent
{
    public function __construct(public string $code)
    {
        // just promotions
    }

    public function render(): string
    {
        return '<p class="shout">' . strtoupper(trim($this->code)) . '</p>';
    }
}
