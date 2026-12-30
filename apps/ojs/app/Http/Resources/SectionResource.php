<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\AssignableEditorResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Section;

/** @mixin Section */
final class SectionResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->fields(),
            'isInactive' => $this->is_inactive,
            'isEditorRestricted' => $this->editor_restricted,
            'isIndexed' => $this->meta_indexed,
            'isPeerReviewed' => $this->meta_reviewed,
            'abstractsNotRequired' => $this->abstracts_not_required,
            'abstractWordCount' => $this->abstract_word_count,
            'hideTitle' => $this->hide_title,
            'hideAuthor' => $this->hide_author,
            'reviewFormId' => $this->review_form_id,
            // Null for those who do not need to know.
            'editors' => $this->resource->relationLoaded('automaticEditors') ? AssignableEditorResource::collection($this->automaticEditors) : null,
            ...$this->can(),
        ];
    }
}
