<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\FailedJob;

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
