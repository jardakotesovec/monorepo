<?php

namespace App\Http\Requests\Auth;

use App\Captcha\Captchas;
use App\Models\Journal;
use App\Models\Site;
use App\Models\UserGroup;
use App\Queries\RegistrationOffer;
use App\Support\CurrentJournal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class RegisterRequest extends FormRequest
{
    use AccountRules;

    /** @var Collection<int, UserGroup>|null */
    private ?Collection $offered = null;

    public function rules(CurrentJournal $journal, Captchas $captchas): array
    {
        return [
            ...$this->accountRules(),
            'affiliation' => ['required', 'string', 'max:255'],
            'interests' => ['nullable', 'string', 'max:2000'],
            'userGroups' => ['array'],
            'userGroups.*' => ['integer', Rule::in($this->offered()->modelKeys())],
            'emailConsent' => ['boolean'],
            'source' => ['nullable', 'string'],
            ...$this->consentRules($journal->get()),
            ...$captchas->rules(Captchas::REGISTER, $this),
        ];
    }

    /** @return Collection<int, UserGroup> */
    public function chosenGroups(): Collection
    {
        return $this->offered()->find($this->validated('userGroups', []));
    }

    /** @return list<string> */
    public function interests(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', (string) $this->input('interests')))));
    }

    public function messages(): array
    {
        return [
            ...$this->accountMessages(),
            'privacyConsent.accepted' => __('user.profile.form.privacyConsentRequired'),
            'sitePrivacyConsent.accepted' => __('user.register.form.missingSiteConsent'),
        ];
    }

    /** @return Collection<int, UserGroup> */
    private function offered(): Collection
    {
        return $this->offered ??= RegistrationOffer::groups(app(CurrentJournal::class)->get());
    }

    /** @return array<string, list<mixed>> */
    private function consentRules(?Journal $journal): array
    {
        if ($journal !== null) {
            return RegistrationOffer::hasPrivacyStatement($journal) ? ['privacyConsent' => ['accepted']] : [];
        }

        return [
            ...Site::current()->privacy_statement->isEmpty() ? [] : ['sitePrivacyConsent' => ['accepted']],
            // By id of the journal.
            'journalPrivacyConsent' => ['array'],
        ];
    }

    /**
     * On the form of the site each journal has a consent of its own.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        if (app(CurrentJournal::class)->get() !== null || config('ojs.sitewide_privacy_statement')) {
            return [];
        }

        return [fn (Validator $validator) => $this->offered()->whereIn('user_group_id', Arr::wrap($this->input('userGroups')))
            ->pluck('journal')->unique('journal_id')
            ->reject(fn (Journal $journal) => $journal->privacy_statement->isEmpty() || $this->boolean("journalPrivacyConsent.$journal->id"))
            ->each(fn (Journal $journal) => $validator->errors()->add("journalPrivacyConsent.$journal->id", __('user.register.form.missingContextConsent'))),
        ];
    }
}
