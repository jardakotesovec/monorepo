<?php

namespace App\Http\Resources\Publications;

use App\Http\Resources\Resource;
use App\Models\DataCitation;
use Illuminate\Http\Request;

/** @mixin DataCitation */
final class DataCitationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, ...$this->fields()];
    }
}
