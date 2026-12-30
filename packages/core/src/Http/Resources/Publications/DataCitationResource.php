<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\DataCitation;

/** @mixin DataCitation */
final class DataCitationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, ...$this->fields()];
    }
}
