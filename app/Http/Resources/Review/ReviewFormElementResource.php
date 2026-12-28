<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Resource;
use App\Models\ReviewFormElement;
use Illuminate\Http\Request;

/** @mixin ReviewFormElement */
final class ReviewFormElementResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->element_type),
            'question' => $this->question,
            'description' => $this->description,
            'isRequired' => $this->required,
            // The authors get to read the answer.
            'isForAuthor' => $this->included,
            /** @var list<array<string, string>>|null */
            'options' => $this->element_type->hasOptions() ? array_column($this->resource->optionList(), 'label') : null,
        ];
    }
}
