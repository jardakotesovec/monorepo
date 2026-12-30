<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewForm;

/**
 * Needs the counts `open_reviews` and `completed_reviews`.
 *
 * @mixin ReviewForm
 */
final class ReviewFormResource extends Resource
{
    public function toArray(Request $request): array
    {
        $open = (int) $this->resource->getAttribute('open_reviews');
        $completed = (int) $this->resource->getAttribute('completed_reviews');
        $isInUse = $open + $completed > 0;
        $mayChange = Gate::allows('update', $this->resource);

        return [
            'id' => $this->id,
            ...$this->fields(),
            'isActive' => $this->is_active,
            'reviews' => ['open' => $open, 'completed' => $completed],
            'can' => [
                'activate' => $mayChange,
                'copy' => $mayChange,
                // Not when a reviewer has got it.
                'update' => $mayChange && ! $isInUse,
                'delete' => $mayChange && ! $isInUse,
            ],
        ];
    }
}
