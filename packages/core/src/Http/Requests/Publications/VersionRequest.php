<?php

namespace Pkp\Core\Http\Requests\Publications;

use Illuminate\Validation\Rule;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewRound;

/** What a version is, and whether it is only a small correction, which it is unless told otherwise. For a new version also the review rounds it follows from. */
final class VersionRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->routeIs('*.versions.store');

        return [
            'versionStage' => [$isNew ? 'nullable' : 'required', $this->enumRule(ApplicationDefinition::current()->versionStages())],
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
