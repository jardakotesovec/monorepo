<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Funder;

/** @mixin Funder */
final class FunderResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'ror' => $this->ror, 'displayName' => $this->resource->displayName(), ...$this->fields()];
    }
}
