<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Captcha\Captchas;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Support\CurrentContext;

final class RegisterRequest extends FormRequest
{
    use AccountRules;

    /** @var Collection<int, UserGroup>|null */
    private ?Collection $offered = null;

    public function rules(CurrentContext $context, Captchas $captchas): array
    {
        return [
            ...$this->accountRules(),
            'affiliation' => ['required', 'string', 'max:255'],
            'interests' => ['nullable', 'string', 'max:2000'],
            'userGroups' => ['array'],
            'userGroups.*' => ['integer', Rule::in($this->offered()->modelKeys())],
            'emailConsent' => ['boolean'],
            'source' => ['nullable', 'string'],
            ...$this->consentRules($context->get()),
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
        return $this->offered ??= RegistrationOffer::groups(app(CurrentContext::class)->get());
    }

    /** @return array<string, list<mixed>> */
    private function consentRules(?Context $context): array
    {
        if ($context !== null) {
            return RegistrationOffer::hasPrivacyStatement($context) ? ['privacyConsent' => ['accepted']] : [];
        }

        return [
            ...Site::current()->privacy_statement->isEmpty() ? [] : ['sitePrivacyConsent' => ['accepted']],
            // By id of the context.
            'journalPrivacyConsent' => ['array'],
        ];
    }

    /**
     * On the form of the site each context has a consent of its own.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        if (app(CurrentContext::class)->get() !== null || config('pkp.sitewide_privacy_statement')) {
            return [];
        }

        return [fn (Validator $validator) => $this->offered()->whereIn('user_group_id', Arr::wrap($this->input('userGroups')))
            ->pluck('context')->unique(ApplicationDefinition::current()->context()->key)
            ->reject(fn (Context $context) => $context->privacy_statement->isEmpty() || $this->boolean("journalPrivacyConsent.$context->id"))
            ->each(fn (Context $context) => $validator->errors()->add("journalPrivacyConsent.$context->id", __('user.register.form.missingContextConsent'))),
        ];
    }
}
