<?php

namespace App\Http\Resources;

use App\Models\FailedJob;
use Illuminate\Http\Request;

/**
 * For whoever looks for the reason. What the job was given is not shown.
 *
 * @mixin FailedJob
 */
final class FailedJobDetailsResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            ...new FailedJobResource($this->resource)->toArray($request),
            'trace' => $this->trace(),
        ];
    }
}
