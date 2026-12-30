<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** A list: `data`, and for pages also `links` and `meta`. */
final class ResourceCollection extends AnonymousResourceCollection
{
    /**
     * @param  array<string, mixed>  $paginated
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'links' => $default['links'],
            'meta' => [
                'page' => $paginated['current_page'],
                'perPage' => $paginated['per_page'],
                'lastPage' => $paginated['last_page'] ?? null,
                'total' => $paginated['total'] ?? null,
            ],
        ];
    }
}
