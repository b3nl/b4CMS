<?php

declare(strict_types=1);

namespace b4CMS\Rendering;

use b4CMS\Exceptions\UnsupportedPageDataException;
use b4CMS\Http\Resources\{PageResourceFactory, PostResourceFactory, TagResourceFactory};
use b4CMS\Models\{Page, Post, Tag};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Turns the data a page is rendered with into plain arrays, for hosts that render with JSON (Inertia).
 *
 * Models become their resources, paginators their items and meta, collections lists; arrays are walked, scalars and
 * null stay. Anything else throws instead of leaking an object or dropping data.
 */
final readonly class PageDataSerializer
{
    public function __construct(
        private PageResourceFactory $pageResourceFactory,
        private PostResourceFactory $postResourceFactory,
        private TagResourceFactory $tagResourceFactory,
    ) {
        // just promotions
    }

    private function serializeValue(mixed $value): array|bool|float|int|string|null
    {
        return match (true) {
            $value === null, is_scalar($value) => $value,
            is_array($value) => $this->toArray($value),
            $value instanceof Post => $this->postResourceFactory->make($value)->resolve(),
            $value instanceof Page => $this->pageResourceFactory->make($value)->resolve(),
            $value instanceof Tag => $this->tagResourceFactory->make($value)->resolve(),
            $value instanceof LengthAwarePaginator => [
                'data' => $this->serializeValue(array_values($value->items())),
                'meta' => [
                    'current_page' => $value->currentPage(),
                    'last_page' => $value->lastPage(),
                    'per_page' => $value->perPage(),
                    'total' => $value->total(),
                ],
            ],
            $value instanceof Collection => $this->serializeValue($value->values()->all()),
            default => throw UnsupportedPageDataException::forType(
                get_debug_type($value),
            ),
        };
    }

    /**
     * Serializes the data of a page recursively.
     *
     * @param mixed[] $data
     *
     * @throws UnsupportedPageDataException If a value has no plain form.
     *
     * @return mixed[]
     */
    public function toArray(array $data): array
    {
        return array_map($this->serializeValue(...), $data);
    }
}
