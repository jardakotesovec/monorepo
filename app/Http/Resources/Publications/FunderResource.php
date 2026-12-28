<?php

namespace App\Http\Resources\Publications;

use App\Http\Resources\Resource;
use App\Models\Funder;
use Illuminate\Http\Request;

/** @mixin Funder */
final class FunderResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'ror' => $this->ror, 'displayName' => $this->resource->displayName(), ...$this->fields()];
    }
}
