<?php

namespace Pkp\Core\Http\Requests\Submissions;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Submissions\StartOptions;
use Pkp\Core\Submissions\StartQuestions;

/** What can be left out is what the user has no choice in, see StartOptions. */
final class StartSubmissionRequest extends ApiRequest
{
    public function rules(): array
    {
        $context = $this->context();
        $options = $this->options();
        $sections = $options->sections()->pluck(Section::keyName())->all();
        $groups = $options->userGroups()->pluck('user_group_id')->all();

        return [
            'locale' => [count($context->submissionLocales()) > 1 ? 'required' : 'filled', Rule::in($context->submissionLocales())],
            'sectionId' => [...$this->presenceOfSection($sections), 'integer', Rule::in($sections)],
            ...array_map(fn (array $rules) => ['required', ...$rules], app(StartQuestions::class)->rules($this)),
            'userGroupId' => ['filled', 'integer', Rule::in($groups)],
            ...$this->fieldRules(Publication::class, $context->submissionLocales(), ['title'], creating: false),
            'submissionRequirements' => $context->submission_checklist->isEmpty() ? ['boolean'] : ['required', 'accepted'],
            'privacyConsent' => RegistrationOffer::hasPrivacyStatement($context) ? ['required', 'accepted'] : ['boolean'],
        ];
    }

    /** It was open when the form was. */
    public function messages(): array
    {
        return ['sectionId.in' => __('api.submission.400.inactiveSection')];
    }

    public function options(): StartOptions
    {
        return once(fn () => new StartOptions($this->context(), $this->user()));
    }

    /** Null if it was left out where it can be. */
    public function section(): ?Section
    {
        return $this->options()->sections()->firstWhere('id', $this->integer('sectionId'))
            ?? (Section::isRequired() ? $this->options()->sections()->firstOrFail() : null);
    }

    /**
     * @param  list<int>  $sections
     * @return list<string>
     */
    private function presenceOfSection(array $sections): array
    {
        return match (true) {
            ! Section::isRequired() => ['nullable'],
            count($sections) > 1 => ['required'],
            default => ['filled'],
        };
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

    private function context(): Context
    {
        return $this->route('context');
    }
}
