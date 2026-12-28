<?php

namespace App\Http\Requests\Publications;

use App\Enums\VersionStage;
use App\Http\Requests\ApiRequest;
use App\Models\ReviewRound;
use Illuminate\Validation\Rule;

/** What a version is, and whether it is only a small correction, which it is unless told otherwise. For a new version also the review rounds it follows from. */
final class VersionRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->routeIs('*.versions.store');

        return [
            'versionStage' => [$isNew ? 'nullable' : 'required', $this->enumRule(VersionStage::class)],
            'isMinor' => ['boolean'],
            ...$isNew ? [
                'reviewRoundIds' => ['array', 'list'],
                'reviewRoundIds.*' => ['integer', 'distinct', Rule::exists(ReviewRound::class, 'review_round_id')
                    ->where('submission_id', $this->route('submission')->id)],
            ] : [],
        ];
    }

    public function stage(): ?VersionStage
    {
        return $this->enumCase(VersionStage::class, $this->validated('versionStage'));
    }
}
