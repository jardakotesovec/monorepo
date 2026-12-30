<?php

namespace App\Http\Resources;

use App\Models\IssueGalley;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;

/** @mixin IssueGalley */
final class IssueGalleyResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'locale' => $this->locale,
            'urlPath' => $this->url_path,
            ...$this->fields(),
            'file' => $this->file === null ? null : [
                'name' => $this->file->original_file_name,
                'type' => $this->file->file_type,
                'size' => $this->file->file_size,
            ],
        ];
    }
}
