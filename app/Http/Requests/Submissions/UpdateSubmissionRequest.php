<?php

namespace App\Http\Requests\Submissions;

use App\Http\Requests\ApiRequest;
use App\Models\Submission;
use App\Submissions\StartOptions;
use Illuminate\Validation\Rule;

/** Language, section and the message to the editors belong to a draft. UpdateDraft refuses them later. */
final class UpdateSubmissionRequest extends ApiRequest
{
    public function rules(): array
    {
        $submission = $this->route('submission');

        return [
            ...$this->fieldRules(Submission::class),
            'locale' => ['filled', Rule::in([...$submission->journal->submissionLocales(), $submission->locale])],
            'sectionId' => ['filled', 'integer', Rule::in(new StartOptions($submission->journal, $this->user())->sections()->pluck('section_id'))],
        ];
    }

    public function messages(): array
    {
        return ['sectionId.in' => __('api.submission.400.inactiveSection')];
    }
}
