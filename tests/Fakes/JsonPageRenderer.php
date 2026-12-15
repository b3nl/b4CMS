<?php

declare(strict_types=1);

namespace b4CMS\Tests\Fakes;

use b4CMS\Contracts\PageRenderer;
use b4CMS\Rendering\PageDataSerializer;
use Illuminate\Http\JsonResponse;

/**
 * A renderer that answers with the page key and its serialized data as JSON, as an Inertia-style host would.
 */
final readonly class JsonPageRenderer implements PageRenderer
{
    public function __construct(private PageDataSerializer $serializer)
    {
        // just promotions
    }

    public function render(string $page, array $data): JsonResponse
    {
        return response()->json(['page' => $page, 'data' => $this->serializer->toArray($data)]);
    }
}
