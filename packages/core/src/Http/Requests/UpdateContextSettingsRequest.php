<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Payments\PaymentMethods;
use Pkp\Core\Rules\TypesOfAgency;

/**
 * One group of the settings of a context.
 *
 * Only what is sent is checked, so a setting that became invalid, such as a
 * block of a plugin that is gone, does not get in the way of the others.
 */
final class UpdateContextSettingsRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    public function rules(): array
    {
        $group = $this->group();
        $locales = $this->context()->formLocales();

        return [
            ...$this->fieldRules(Context::class, $locales, $group->has(...)),
            ...match ($group->name) {
                'appearance' => [
                    ...$this->imageRules(['pageHeaderLogoImage', 'homepageImage', 'favicon', 'contextThumbnail'], $locales),
                    ...$this->styleSheetRules(),
                ],
                'editorialMasthead' => $this->userGroupRules('mastheadUserGroupIds'),
                'emails' => [
                    ...$this->userGroupRules('disableBulkEmailUserGroups'),
                    'envelopeSender' => config('pkp.mail.context_envelope_sender') ? ['sometimes', 'nullable', 'email'] : ['nullable', 'string', 'prohibited'],
                    'copySubmissionAckAddress' => ['bail', 'sometimes', 'nullable', 'string', $this->areEmails(...)],
                ],
                'dois' => [
                    'doiSuffixType' => ['in:default,customPattern,customId'],
                    'doiCreationTime' => [Rule::enum(DoiCreationTime::class)],
                    ...$this->agencyRules(),
                ],
                'payments' => ['paymentPluginName' => ['nullable', Rule::in(array_map(fn (PaymentMethod $method) => $method->name(), app(PaymentMethods::class)->all($this->context())))]],
                'statistics' => $this->statisticsRules(),
                'orcid' => $this->orcidRules(),
                default => [],
            },
        ];
    }

    public function messages(): array
    {
        return ['missing' => __('orcid.manager.settings.description.globallyconfigured')];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return match ($this->group()->name) {
            'dois' => [$this->checkDois(...)],
            'orcid' => [$this->checkOrcid(...)],
            'emails' => [$this->checkBulkEmail(...)],
            'license' => [$this->checkCopyrightHolder(...)],
            'payments' => [$this->checkCurrency(...)],
            default => [],
        };
    }

    private function group(): SettingsGroup
    {
        return $this->route('group');
    }

    private function context(): Context
    {
        return $this->route('context');
    }

    /** What the setting will be: as sent, or as it was. */
    private function result(string $field): mixed
    {
        $name = Str::camel($field);

        return $this->has($name) ? $this->input($name) : $this->context()->getAttribute($field);
    }

    /** @return array<string, list<mixed>> */
    private function userGroupRules(string $name): array
    {
        return [
            $name => ['array', 'list'],
            "$name.*" => ['integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $this->context()->id)],
        ];
    }

    /**
     * A context cannot collect more than the site allows.
     *
     * @return array<string, list<mixed>>
     */
    private function statisticsRules(): array
    {
        $site = Site::current();

        return [
            'enableGeoUsageStats' => [Rule::in($site->geoLevels())],
            'enableInstitutionUsageStats' => $site->enable_institution_usage_stats ? ['boolean'] : ['sometimes', 'declined'],
            'isSushiApiPublic' => $site->is_sushi_api_public ? ['boolean'] : ['sometimes', 'declined'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function orcidRules(): array
    {
        return Site::current()->orcid_enabled
            ? array_fill_keys(['orcidEnabled', 'orcidApiType', 'orcidClientId', 'orcidClientSecret'], ['missing'])
            : ['orcidClientSecret' => ['sometimes', 'nullable', 'string', 'max:255']];
    }

    /** @return array<string, list<mixed>> */
    private function agencyRules(): array
    {
        $agencies = app(RegistrationAgencies::class);

        return [
            'registrationAgency' => ['nullable', Rule::in(array_map(fn (DoiRegistrationAgency $agency) => $agency->name(), $agencies->all($this->context())))],
            'enabledDoiTypes' => ['nullable', 'array', 'list', new TypesOfAgency($this->context(), $agencies)],
        ];
    }

    private function areEmails(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (explode(',', (string) $value) as $address) {
            if (validator(['address' => trim($address)], ['address' => ['required', 'email']])->fails()) {
                $fail('manager.setup.notifications.copySubmissionAckAddress.invalid')->translate();

                return;
            }
        }
    }

    private function checkDois(Validator $validator): void
    {
        if ($this->result('doi_creation_time') === 'immediateCreationTime' && $this->result('doi_suffix_type') !== 'default') {
            $validator->errors()->add(
                $this->has('doiCreationTime') ? 'doiCreationTime' : 'doiSuffixType',
                __('doi.manager.settings.doiCreationTime.immediate.requiresDefaultSuffix'),
            );
        }

        $types = $this->result('doi_suffix_type') === 'customPattern' ? (array) $this->result('enabled_doi_types') : [];

        foreach (array_filter($types, is_string(...)) as $type) {
            $pattern = "doi_{$type}_suffix_pattern";

            // Some types never have one.
            if (Context::field($pattern) !== null && blank($this->result($pattern))) {
                $validator->errors()->add(Str::camel($pattern), __('doi.manager.settings.doiSuffixPattern.required'));
            }
        }
    }

    private function checkOrcid(Validator $validator): void
    {
        if (Site::current()->orcid_enabled || ! $this->result('orcid_enabled')) {
            return;
        }

        foreach (['orcid_api_type', 'orcid_client_id', 'orcid_client_secret'] as $field) {
            if (blank($this->result($field))) {
                $validator->errors()->add(Str::camel($field), __('validation.required', ['attribute' => Str::camel($field)]));
            }
        }
    }

    /** Somebody else holds the copyright: who? */
    private function checkCopyrightHolder(Validator $validator): void
    {
        $locale = $this->context()->primary_locale;
        $name = $this->has('copyrightHolderOther') ? $this->input('copyrightHolderOther') : [];
        $isMissing = $name === null || blank($this->context()->copyright_holder_other->with((array) $name)->in($locale));

        if ($this->hasAny('copyrightHolderType', 'copyrightHolderOther') && $this->result('copyright_holder_type') === 'other' && $isMissing) {
            $validator->errors()->add("copyrightHolderOther.$locale", __('validator.required'));
        }
    }

    /** An amount without a currency is not a price. */
    private function checkCurrency(Validator $validator): void
    {
        if ($this->hasAny('paymentsEnabled', 'currency') && $this->result('payments_enabled') && blank($this->result('currency'))) {
            $validator->errors()->add('currency', __('validator.required'));
        }
    }

    private function checkBulkEmail(Validator $validator): void
    {
        if ($this->has('disableBulkEmailUserGroups') && ! $this->user()->isSiteAdmin()) {
            $validator->errors()->add('disableBulkEmailUserGroups', __('admin.settings.disableBulkEmailRoles.adminOnly'));
        }
    }
}
