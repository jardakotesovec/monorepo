<?php

namespace App\Http\Resources;

use App\Models\AnnouncementType;
use Illuminate\Http\Request;

/** @mixin AnnouncementType */
final class AnnouncementTypeResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return ['id' => $this->id, ...$this->fields(), ...$this->can()];
    }
}
