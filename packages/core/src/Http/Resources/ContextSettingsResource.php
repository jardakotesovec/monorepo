<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Files\WebsiteFiles;
use Pkp\Core\Localization\CurrencyNames;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Payments\PaymentMethods;

/**
 * One group of the settings of a context, with what its form needs besides. A secret is never shown, only whether there is one.
 *
 * @mixin Context
 */
final class ContextSettingsResource extends Resource
{
    public function __construct(Context $context, private readonly SettingsGroup $group)
    {
        parent::__construct($context);
    }

    public function toArray(Request $request): array
    {
        return [
            ...$this->fields($this->group->has(...)),
            ...match ($this->group->name) {
                'appearance' => $this->files(),
                'dois' => $this->agencies(app(RegistrationAgencies::class)),
                'orcid' => [
                    'hasOrcidClientSecret' => filled($this->orcid_client_secret),
                    'isManagedBySite' => Site::current()->orcid_enabled,
                    // What counts instead of the settings of the context.
                    'siteOrcidApiType' => Site::current()->orcid_enabled ? Site::current()->orcid_api_type : null,
                    'siteOrcidClientId' => Site::current()->orcid_enabled ? Site::current()->orcid_client_id : null,
                ],
                'emails' => [
                    // The person who runs the server decides.
                    'canSetEnvelopeSender' => (bool) config('pkp.mail.context_envelope_sender'),
                    'signatureVariables' => Variable::describe(Arr::except(Variable::in(ContextVariables::class), 'contextSignature')),
                ],
                'payments' => [
                    'currencies' => CurrencyNames::all($this->currency),
                    'paymentMethods' => array_map(
                        fn (PaymentMethod $method) => ['name' => $method->name(), 'title' => $method->title()],
                        app(PaymentMethods::class)->all($this->resource),
                    ),
                ],
                'statistics' => [
                    'enableGeoUsageStats' => $this->geoLevel(),
                    'enableInstitutionUsageStats' => $this->hasInstitutionStatistics(),
                    // What the site collects. A context cannot have more.
                    /** @var list<string> */
                    'availableGeoLevels' => Site::current()->geoLevels(),
                    'hasInstitutionStatistics' => Site::current()->enable_institution_usage_stats,
                    'hasPublicSushiApi' => Site::current()->is_sushi_api_public,
                ],
                default => [],
            },
            ...$this->choices(),
        ];
    }

    /** @return array<string, mixed> what only this application has */
    private function choices(): array
    {
        return app(SettingsGroups::class)->choices($this->group->name, $this->resource);
    }

    private function agencies(RegistrationAgencies $agencies): array
    {
        return [
            // Without what is gone since: types of older versions, and an agency whose plugin is off.
            /** @var list<string> */
            'enabledDoiTypes' => DoiSettings::chosenTypes($this->resource),
            'registrationAgency' => $agencies->chosen($this->resource)?->name(),
            'registrationAgencies' => array_map(
                fn (DoiRegistrationAgency $agency) => [
                    'name' => $agency->name(),
                    'title' => $agency->title(),
                    'types' => $agency->types(),
                    // With the settings of the account.
                    'plugin' => app(Extensions::class)->pluginOf($agency),
                    'problems' => $agency->problems($this->resource),
                ],
                $agencies->all($this->resource),
            ),
        ];
    }

    private function files(): array
    {
        $files = app(WebsiteFiles::class);
        $described = ['styleSheet' => $files->describe($this->resource, WebsiteFiles::STYLE_SHEET)];

        foreach (['page_header_logo_image', 'homepage_image', 'favicon', 'context_thumbnail'] as $field) {
            $described[Str::camel($field)] = (object) $files->describe($this->resource, $field);
        }

        return $described;
    }
}
