<?php

namespace Pkp\Core\Http\Requests\Submissions;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Submissions\StartOptions;
use Pkp\Core\Submissions\StartQuestions;

/** What was chosen at the start and the message to the editors belong to a draft. UpdateDraft refuses them later. */
final class UpdateSubmissionRequest extends ApiRequest
{
    public function rules(): array
    {
        $submission = $this->route('submission');

        return [
            ...$this->fieldRules(Submission::class),
            'locale' => ['filled', Rule::in([...$submission->context->submissionLocales(), $submission->locale])],
            'sectionId' => [Section::isRequired() ? 'filled' : 'nullable', 'integer', Rule::in(new StartOptions($submission->context, $this->user())->sections()->pluck('id'))],
            ...array_map(fn (array $rules) => ['filled', ...$rules], $this->questions()->rules($this)),
        ];
    }

    /** Without the answers, whose attributes can have other names. */
    public function changes(): array
    {
        return Arr::except(parent::changes(), array_map(Str::snake(...), array_keys($this->questions()->rules($this))));
    }

    /** @return array<string, mixed> attributes of the submission */
    public function answers(): array
    {
        return $this->questions()->answers($this);
    }

    public function messages(): array
    {
        return ['sectionId.in' => __('api.submission.400.inactiveSection')];
    }

    private function questions(): StartQuestions
    {
        return app(StartQuestions::class);
    }
}
