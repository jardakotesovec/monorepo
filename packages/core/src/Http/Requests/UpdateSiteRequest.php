<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Http\Resources\SiteResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

final class UpdateSiteRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    public function rules(): array
    {
        $locales = Site::current()->locales();

        return [
            ...$this->fieldRules(Site::class, $locales, [...SiteResource::FIELDS, 'page_header_title_image', 'style_sheet']),
            ...$this->imageRules(['pageHeaderTitleImage'], $locales),
            ...$this->styleSheetRules(),
            'minPasswordLength' => ['integer', 'min:4', 'max:64'],
            'redirectContextId' => ['sometimes', 'nullable', 'integer', Rule::exists(Context::class, ApplicationDefinition::current()->context()->key)->where('enabled', true)],
            'enableBulkEmails' => ['array', 'list'],
            'enableBulkEmails.*' => ['integer', 'distinct', Rule::exists(Context::class, ApplicationDefinition::current()->context()->key)],
            'orcidClientSecret' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /** The identifier is not on the screen while the site is no platform, so nobody could correct it. */
    protected function prepareForValidation(): void
    {
        if ($this->has('isSiteSushiPlatform') && ! $this->boolean('isSiteSushiPlatform')) {
            $this->getInputSource()->remove('sushiPlatformId');
        }
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $this->requireTogether($validator, 'is_site_sushi_platform', ['sushi_platform_id']);
            $this->requireTogether($validator, 'orcid_enabled', ['orcid_api_type', 'orcid_client_id', 'orcid_client_secret']);
        }];
    }

    /**
     * What is switched on needs its settings. Says nothing if the request is about something else.
     *
     * @param  list<string>  $fields
     */
    private function requireTogether(Validator $validator, string $switch, array $fields): void
    {
        $result = fn (string $field) => $this->has(Str::camel($field)) ? $this->input(Str::camel($field)) : Site::current()->getAttribute($field);

        if (! $this->hasAny(array_map(Str::camel(...), [$switch, ...$fields])) || ! $result($switch)) {
            return;
        }

        foreach ($fields as $field) {
            if (blank($result($field))) {
                $validator->errors()->add(Str::camel($field), $field === 'sushi_platform_id'
                    ? __('admin.settings.statistics.sushiPlatform.sushiPlatformID.required')
                    : __('validation.required', ['attribute' => Str::camel($field)]));
            }
        }
    }
}
