<?php

namespace App\Http\Resources;

use App\Dois\RegistrationAgencies;
use App\Enums\DoiType;
use App\Enums\JournalSettingsGroup;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Extensions\Contracts\PaymentMethod;
use App\Extensions\Extensions;
use App\Files\WebsiteFiles;
use App\Localization\CurrencyNames;
use App\Mail\Variable;
use App\Mail\Variables\JournalVariables;
use App\Models\Journal;
use App\Models\Site;
use App\Payments\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * One group of the settings of a journal. A secret is never shown, only whether there is one.
 *
 * @mixin Journal
 */
final class JournalSettingsResource extends Resource
{
    public function __construct(Journal $journal, private readonly JournalSettingsGroup $group)
    {
        parent::__construct($journal);
    }

    public function toArray(Request $request): array
    {
        return [
            ...$this->fields($this->group->has(...)),
            ...match ($this->group) {
                JournalSettingsGroup::Appearance => $this->files(),
                JournalSettingsGroup::Orcid => [
                    'hasOrcidClientSecret' => filled($this->orcid_client_secret),
                    'isManagedBySite' => Site::current()->orcid_enabled,
                    // What counts instead of the settings of the journal.
                    'siteOrcidApiType' => Site::current()->orcid_enabled ? Site::current()->orcid_api_type : null,
                    'siteOrcidClientId' => Site::current()->orcid_enabled ? Site::current()->orcid_client_id : null,
                ],
                JournalSettingsGroup::Emails => [
                    // The person who runs the server decides.
                    'canSetEnvelopeSender' => (bool) config('ojs.mail.journal_envelope_sender'),
                    'signatureVariables' => Variable::describe(Arr::except(Variable::in(JournalVariables::class), 'contextSignature')),
                ],
                JournalSettingsGroup::Dois => [
                    // Without what is gone since: types of older versions, and an agency whose plugin is off.
                    'enabledDoiTypes' => array_values(array_filter($this->enabled_doi_types, fn (string $type) => DoiType::tryFrom($type) !== null)),
                    'registrationAgency' => app(RegistrationAgencies::class)->chosen($this->resource)?->name(),
                    'registrationAgencies' => array_map(
                        fn (DoiRegistrationAgency $agency) => [
                            'name' => $agency->name(),
                            'title' => $agency->title(),
                            /** @var list<string> */
                            'types' => array_column($agency->types(), 'value'),
                            // With the settings of the account.
                            'plugin' => app(Extensions::class)->pluginOf($agency),
                            'problems' => $agency->problems($this->resource),
                        ],
                        app(RegistrationAgencies::class)->all($this->resource),
                    ),
                ],
                JournalSettingsGroup::Archiving => [
                    // The programs of the networks cannot sign in.
                    'isClosedToVisitors' => ! $this->enabled || $this->restrict_site_access,
                ],
                JournalSettingsGroup::Payments => [
                    'paymentMethods' => array_map(
                        fn (PaymentMethod $method) => ['name' => $method->name(), 'title' => $method->title()],
                        app(PaymentMethods::class)->all($this->resource),
                    ),
                    'currencies' => CurrencyNames::all($this->currency),
                ],
                JournalSettingsGroup::Subscriptions => [
                    // Otherwise nobody hears of online payments.
                    'isPaymentPossible' => app(PaymentMethods::class)->of($this->resource) !== null,
                ],
                JournalSettingsGroup::Statistics => [
                    'enableGeoUsageStats' => $this->geoLevel(),
                    'enableInstitutionUsageStats' => $this->hasInstitutionStatistics(),
                    // What the site collects. A journal cannot have more.
                    'availableGeoLevels' => Site::current()->geoLevels(),
                    'hasInstitutionStatistics' => Site::current()->enable_institution_usage_stats,
                    'hasPublicSushiApi' => Site::current()->is_sushi_api_public,
                ],
                default => [],
            },
        ];
    }

    private function files(): array
    {
        $files = app(WebsiteFiles::class);
        $described = ['styleSheet' => $files->describe($this->resource, WebsiteFiles::STYLE_SHEET)];

        foreach (['page_header_logo_image', 'homepage_image', 'favicon', 'journal_thumbnail'] as $field) {
            $described[Str::camel($field)] = (object) $files->describe($this->resource, $field);
        }

        return $described;
    }
}
