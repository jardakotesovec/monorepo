<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\Genre;

/** @mixin Genre */
final class GenreResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->entry_key,
            // The key of a genre that the application brings cannot be changed.
            'isDefault' => $this->isDefault(),
            ...$this->fields(),
            'category' => $this->enum($this->category),
            'isDependent' => (bool) $this->dependent,
            'isSupplementary' => (bool) $this->supplementary,
            'isRequired' => (bool) $this->required,
            'supportsFileVariants' => (bool) $this->supports_file_variants,
            'isEnabled' => $this->enabled,
            ...$this->can(),
        ];
    }
}
