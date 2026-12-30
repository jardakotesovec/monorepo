<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\RorOrganization;

/** @mixin RorOrganization */
final class RorOrganizationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['ror' => $this->ror, 'displayName' => $this->resource->displayName(), ...$this->fields()];
    }
}
