<?php

namespace App\Http\Resources\Publications;

use App\Http\Resources\Resource;
use App\Models\RorOrganization;
use Illuminate\Http\Request;

/** @mixin RorOrganization */
final class RorOrganizationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['ror' => $this->ror, 'displayName' => $this->resource->displayName(), ...$this->fields()];
    }
}
