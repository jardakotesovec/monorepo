<?php

namespace App\Http\Requests;

use App\Enums\FileStage;
use App\Enums\MediaVariant;
use App\Http\Requests\Concerns\DescribesFile;
use Illuminate\Validation\Rule;

final class UpdateSubmissionFileRequest extends ApiRequest
{
    use DescribesFile;

    public function rules(): array
    {
        $file = $this->route('file');
        $canChangeVariant = $file->file_stage === FileStage::Media && $file->variant_group_id === null;

        return [
            ...$this->descriptionRules($this->route('submission'), $file->file_stage, $file->genre_id),
            // Variants are of one type.
            ...($file->variant_group_id === null ? [] : ['genreId' => ['sometimes', Rule::in([$file->genre_id])]]),
            'variantType' => [Rule::prohibitedIf(! $canChangeVariant), 'filled', $this->enumRule(MediaVariant::class)],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return $this->hasAny(['genreId', 'variantType']) ? [$this->checkVariant(...)] : [];
    }
}
