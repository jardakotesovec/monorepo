<?php

namespace App\Http\Requests\Submissions;

use App\Http\Requests\ApiRequest;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Models\UserGroup;
use App\Queries\RegistrationOffer;
use App\Submissions\StartOptions;
use Illuminate\Validation\Rule;

/** What can be left out is what the user has no choice in, see StartOptions. */
final class StartSubmissionRequest extends ApiRequest
{
    public function rules(): array
    {
        $journal = $this->journal();
        $options = $this->options();
        $sections = $options->sections()->pluck('section_id')->all();
        $groups = $options->userGroups()->pluck('user_group_id')->all();

        return [
            'locale' => [count($journal->submissionLocales()) > 1 ? 'required' : 'filled', Rule::in($journal->submissionLocales())],
            'sectionId' => [count($sections) > 1 ? 'required' : 'filled', 'integer', Rule::in($sections)],
            'userGroupId' => ['filled', 'integer', Rule::in($groups)],
            ...$this->fieldRules(Publication::class, $journal->submissionLocales(), ['title'], creating: false),
            'submissionRequirements' => $journal->submission_checklist->isEmpty() ? ['boolean'] : ['required', 'accepted'],
            'privacyConsent' => RegistrationOffer::hasPrivacyStatement($journal) ? ['required', 'accepted'] : ['boolean'],
        ];
    }

    /** It was open when the form was. */
    public function messages(): array
    {
        return ['sectionId.in' => __('api.submission.400.inactiveSection')];
    }

    public function options(): StartOptions
    {
        return once(fn () => new StartOptions($this->journal(), $this->user()));
    }

    public function section(): Section
    {
        return $this->options()->sections()->firstWhere('section_id', $this->integer('sectionId')) ?? $this->options()->sections()->firstOrFail();
    }

    public function userGroup(): UserGroup
    {
        return $this->options()->userGroups()->firstWhere('user_group_id', $this->integer('userGroupId')) ?? $this->options()->userGroups()->firstOrFail();
    }

    protected function prepareForValidation(): void
    {
        if ($obstacle = $this->options()->obstacle()) {
            throw $obstacle;
        }
    }

    private function journal(): Journal
    {
        return $this->route('journal');
    }
}
