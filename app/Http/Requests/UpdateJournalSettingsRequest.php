<?php

namespace App\Http\Requests;

use App\Dois\RegistrationAgencies;
use App\Enums\JournalSettingsGroup as Group;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Extensions\Contracts\PaymentMethod;
use App\Http\Requests\Concerns\TakesWebsiteFiles;
use App\Models\Journal;
use App\Models\Site;
use App\Models\UserGroup;
use App\Payments\PaymentMethods;
use App\Rules\DoiSuffixPattern;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * One group of the settings of a journal.
 *
 * Only what is sent is checked, so a setting that became invalid, such as a
 * block of a plugin that is gone, does not get in the way of the others.
 */
final class UpdateJournalSettingsRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    /** Which pattern a type of DOI needs. */
    private const array DOI_PATTERNS = [
        'publication' => 'doi_publication_suffix_pattern',
        'representation' => 'doi_representation_suffix_pattern',
        'issue' => 'doi_issue_suffix_pattern',
    ];

    public function rules(): array
    {
        $group = $this->group();

        return [
            ...$this->fieldRules(Journal::class, $this->journal()->formLocales(), $group->has(...)),
            ...match ($group) {
                Group::Appearance => [
                    ...$this->imageRules(['pageHeaderLogoImage', 'homepageImage', 'favicon', 'journalThumbnail'], $this->journal()->formLocales()),
                    ...$this->styleSheetRules(),
                ],
                Group::EditorialMasthead => $this->userGroupRules('mastheadUserGroupIds'),
                Group::Emails => [
                    ...$this->userGroupRules('disableBulkEmailUserGroups'),
                    'envelopeSender' => config('ojs.mail.journal_envelope_sender') ? ['sometimes', 'nullable', 'email'] : ['prohibited'],
                    'copySubmissionAckAddress' => ['sometimes', 'nullable', 'string', $this->areEmails(...)],
                ],
                Group::Dois => [
                    'doiSuffixType' => ['in:default,customPattern,customId'],
                    ...array_fill_keys(array_map(Str::camel(...), array_values(self::DOI_PATTERNS)), ['nullable', 'string', 'max:255', new DoiSuffixPattern]),
                    'registrationAgency' => ['nullable', Rule::in(array_map(fn (DoiRegistrationAgency $agency) => $agency->name(), $this->agencies()))],
                    'doiCreationTime' => ['in:immediateCreationTime,copyEditCreationTime,publicationCreationTime,neverCreationTime'],
                ],
                Group::Payments => [
                    'paymentPluginName' => ['nullable', Rule::in(array_map(
                        fn (PaymentMethod $method) => $method->name(),
                        app(PaymentMethods::class)->all($this->journal()),
                    ))],
                ],
                Group::Statistics => $this->statisticsRules(),
                Group::Orcid => $this->orcidRules(),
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
        return match ($this->group()) {
            Group::Dois => [$this->checkDois(...)],
            Group::Orcid => [$this->checkOrcid(...)],
            Group::Emails => [$this->checkBulkEmail(...)],
            Group::License => [$this->checkCopyrightHolder(...)],
            Group::Payments => [$this->checkCurrency(...)],
            default => [],
        };
    }

    private function group(): Group
    {
        return $this->route('group');
    }

    private function journal(): Journal
    {
        return $this->route('journal');
    }

    /** What the setting will be: as sent, or as it was. */
    private function result(string $field): mixed
    {
        $name = Str::camel($field);

        return $this->has($name) ? $this->input($name) : $this->journal()->getAttribute($field);
    }

    /** @return array<string, list<mixed>> */
    private function userGroupRules(string $name): array
    {
        return [
            $name => ['array', 'list'],
            "$name.*" => ['integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $this->journal()->id)],
        ];
    }

    /**
     * A journal cannot collect more than the site allows.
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

        $agency = $this->agency();

        if ($agency !== null && $this->has('enabledDoiTypes')
            && array_diff((array) $this->input('enabledDoiTypes'), array_column($agency->types(), 'value')) !== []) {
            $validator->errors()->add('enabledDoiTypes', __('doi.manager.settings.enabledDoiTypes.error'));
        }

        foreach (self::DOI_PATTERNS as $type => $pattern) {
            if ($this->result('doi_suffix_type') === 'customPattern'
                && in_array($type, (array) $this->result('enabled_doi_types'), true)
                && blank($this->result($pattern))) {
                $validator->errors()->add(Str::camel($pattern), __('doi.manager.settings.doiSuffixPattern.required'));
            }
        }
    }

    /** An agency that is chosen takes some types of DOIs only. The others get none any more. */
    public function changes(): array
    {
        $changes = parent::changes();
        $agency = $this->agency();

        return $this->has('registrationAgency') && $agency !== null
            ? [...$changes, 'enabled_doi_types' => array_values(array_intersect($this->result('enabled_doi_types'), array_column($agency->types(), 'value')))]
            : $changes;
    }

    /** The one that will be in use. */
    private function agency(): ?DoiRegistrationAgency
    {
        return array_find($this->agencies(), fn (DoiRegistrationAgency $agency) => $agency->name() === $this->result('registration_agency'));
    }

    /** @return list<DoiRegistrationAgency> */
    private function agencies(): array
    {
        return app(RegistrationAgencies::class)->all($this->journal());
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
        $locale = $this->journal()->primary_locale;
        $name = $this->has('copyrightHolderOther') ? $this->input('copyrightHolderOther') : [];
        $isMissing = $name === null || blank($this->journal()->copyright_holder_other->with((array) $name)->in($locale));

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
